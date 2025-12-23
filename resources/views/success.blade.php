
<!DOCTYPE html>
<html>
<head>
	<title>Payment Successful</title>
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
	<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">
	<style>
		body {
			font-family: 'Kantumruy Pro', sans-serif;
			text-align: center;
			margin-top: 50px;
		}
		h1 {
			color: green;
		}
		p {
			font-size: 20px;
		}
		i {
			color: rgb(255, 255, 255);
			font-size: 80px;
			border: 2px solid green;
			border-radius: 50%;
			padding: 10px;
			padding-right: 10px;
			padding-left: 10px;
			width: 80px;
			background: #28a745;
		}

	</style>
</head>
<body>
	<h1>Payment Successful</h1>
	<p><i class="fa-solid fa-check"></i></p>

	<p>Invoice: {{ $payment->invoice_id }}</p>
	<p>Amount: {{ $payment->amount }} {{ $payment->currency ?? 'KHR' }}</p>
	<p>Status: {{ $payment->status }}</p>
	<p>Paid at: {{ $payment->paid_at ? $payment->paid_at->toDateTimeString() : 'N/A' }}</p>

	<p><a href="/pay">Back to home</a></p>
</body>
</html>

