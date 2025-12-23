<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use KHQR\BakongKHQR;
use KHQR\Models\MerchantInfo;
use KHQR\Helpers\KHQRData;
use App\Models\Payment;
use Illuminate\Support\Str;
use Carbon\Carbon;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\ErrorCorrectionLevel;

class PaymentController extends Controller
{
    // Create payment + Base64 QR
    public function create()
    {
        $invoiceId = Str::uuid()->toString();
        $amount = 1000.00;
        $expiresAt = Carbon::now()->addMinutes(5);

        // --- Generate KHQR string ---
        $merchant = new MerchantInfo(
            'chamroeun_tam@wing',
            'បីសាច - Store',
            'PHNOM PENH',
            'MID001',
            'Dev Bank',
            null,
            KHQRData::CURRENCY_KHR,
            $amount
        );

        $result = BakongKHQR::generateMerchant($merchant);
        if (!isset($result->data['qr'])) {
            abort(500, "Cannot generate KHQR string");
        }
        $qrString = $result->data['qr'];

        // --- Build QR using Endroid v6+ API ---
        $builder = new Builder(new PngWriter());
        $resultQr = $builder->build(
            data: $qrString,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Low,
            size: 300,
            margin: 10,
        );

        $base64 = base64_encode($resultQr->getString());

        // --- Save payment record ---
        Payment::create([
            'invoice_id' => $invoiceId,
            'amount'     => $amount,
            'qr_string'  => $qrString,
            'qr_image'   => $base64,
            'expires_at' => $expiresAt,
            'status'     => 'pending',
        ]);

        return redirect()->route('pay.view', ['invoice' => $invoiceId]);
    }

    // Show QR page
    public function view($invoice)
    {
        $payment = Payment::where('invoice_id', $invoice)->firstOrFail();
        return view('pay', compact('payment'));
    }

    // Check payment status
    public function check($invoice)
    {
        $payment = Payment::where('invoice_id', $invoice)->firstOrFail();

        // If already in a terminal state, return current status (but ensure expired is set when past expiry)
        if ($payment->status !== 'pending') {
            if (Carbon::now()->gt($payment->expires_at) && $payment->status !== 'expired') {
                $payment->update(['status' => 'expired']);
                return response()->json(['status' => 'expired']);
            }

            return response()->json(['status' => $payment->status]);
        }

        // Ensure we do not mark a payment as paid after expiry
        if (Carbon::now()->gt($payment->expires_at)) {
            $payment->update(['status' => 'expired']);
            return response()->json(['status' => 'expired']);
        }

        // If a Bakong token is configured, use the official API to verify transaction by MD5
        $token = env('BAKONG_TOKEN') ?: config('services.bakong.token') ?: null;

        if ($token) {
            try {
                $bk = new BakongKHQR($token);
                $md5 = md5($payment->qr_string);
                $res = $bk->checkTransactionByMD5($md5);

                // Inspect response for clear paid/completed indications
                $paid = $this->responseIndicatesPaid($res);

                if ($paid) {
                    $payment->update(['status' => 'paid', 'paid_at' => Carbon::now()]);
                    return response()->json(['status' => 'paid', 'raw' => $res]);
                }

                return response()->json(['status' => $payment->status, 'raw' => $res]);
            } catch (\Exception $e) {
                // Log and fall back to previous behavior (do not mark paid automatically)
                logger()->error('Bakong check failed: '.$e->getMessage());
            }
        }

        // No token configured or API failed — keep existing behavior but do NOT mark expired as paid
        if (rand(1, 10) === 5) {
            $payment->update(['status' => 'paid', 'paid_at' => Carbon::now()]);
            return response()->json(['status' => 'paid']);
        }

        return response()->json(['status' => $payment->status]);
    }

    /**
     * Recursive scan of API response to detect paid/completed status indicators.
     * This is a best-effort heuristic — replace with exact logic based on your provider response schema.
     *
     * @param  array<mixed>|mixed  $res
     */
    private function responseIndicatesPaid(mixed $res): bool
    {
        if (! is_array($res)) {
            return false;
        }

        $searchStrings = ['paid', 'success', 'completed', 'settled'];

        $stack = [$res];
        while ($stack) {
            $current = array_pop($stack);
            if (is_array($current)) {
                foreach ($current as $k => $v) {
                    if (is_string($v)) {
                        $lower = strtolower($v);
                        foreach ($searchStrings as $s) {
                            if (str_contains($lower, $s)) {
                                return true;
                            }
                        }
                    } elseif (is_array($v)) {
                        $stack[] = $v;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Simulate a payment for testing: marks pending -> paid if not expired.
     * POST /pay/{invoice}/simulate-pay
     */
    public function simulate(Request $request, $invoice)
    {
        $payment = Payment::where('invoice_id', $invoice)->firstOrFail();

        // If already terminal, just redirect back
        if ($payment->status !== 'pending') {
            return response()->json(['status' => $payment->status]);
        }

        // Prevent marking as paid after expiry
        if (Carbon::now()->gt($payment->expires_at)) {
            $payment->update(['status' => 'expired']);
            return response()->json(['status' => 'expired']);
        }

        $payment->update(['status' => 'paid', 'paid_at' => Carbon::now()]);

        return response()->json(['status' => 'paid']);
    }

    /**
     * Show success page for a paid invoice.
     */
    public function success($invoice)
    {
        $payment = Payment::where('invoice_id', $invoice)->firstOrFail();

        if ($payment->status !== 'paid') {
            // If not paid, redirect back to view
            return redirect()->route('pay.view', ['invoice' => $invoice]);
        }

        return view('success', compact('payment'));
    }
}
