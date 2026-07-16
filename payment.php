<?php include('header.php');  
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $cartid = $_GET['cart_id'] ?? 0;
    $paymentProof = $_FILES['payment_proof'] ?? null;
    $payment_type = $_POST['payment_method'] ?? 'E-Wallet';
    $payment_amount = $_POST['payment_amount'] ?? 0;
    $payment_date = date('Y-m-d H:i:s');

    if ($paymentProof) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $fileName = basename($paymentProof['name']);
        $targetFilePath = $uploadDir . date("Ymd_His") . '_' . $fileName;
        $qry = $conn->prepare("UPDATE cart_id set c_status = ?, payment_amount=?, payment_date=?, payment_type=? where id = ?");
        $qry->bind_param("sdssi", $targetFilePath, $payment_amount, $payment_date, $payment_type, $cartid);
        $qry->execute();
        if (move_uploaded_file($paymentProof['tmp_name'], $targetFilePath)) {
            $msg = $payment_type === 'FTX' ? 'Simulated FTX payment proof uploaded successfully!' : 'Payment proof uploaded successfully!';
            echo "<script>alert('$msg'); window.location.href='payment.php?cart_id=$cartid';</script>";
        } else {
            echo "<script>alert('Failed to upload payment proof. Please try again.'); window.location.href='checkoutList.php?cart_id=$cartid';</script>";
        }
    } else {
        echo "<script>alert('No payment proof uploaded or there was an error. Please try again.'); window.location.href='checkoutList.php?cart_id=$cartid';</script>";
    }
}

$qry=$conn->prepare("SELECT * FROM cart_id where id = ?");
$qry->bind_param("i", $_GET['cart_id']);
$qry->execute();
$result = $qry->get_result();
$row = $result->fetch_assoc();

?>
<div class="container">
    <div class="card">
        <div class="card-header">
            
        </div>
        <div class="card-body">
            <div class="form-group">
                <h2>Receipt No:<?= htmlspecialchars($row['cart_id']) ?></h2>
            </div>
           <div class="form-group">
                <img src="./<?= htmlspecialchars($row['c_status']) ?>" alt="Payment Proof" width="400" height=500 />
           </div>
           <div class="payment-info">
                <p><strong>Payment Amount:</strong> RM<?= number_format($row['payment_amount'], 2) ?></p>
                <p><strong>Payment Date:</strong> <?= date('d M Y, h:i A', strtotime($row['payment_date'])) ?></p>
                <p><strong>Payment Type:</strong> <?= htmlspecialchars($row['payment_type']) ?></p>
           </div>
            
        </div>
    </div>

</div>

<?php include('footer.php'); ?>
script>
    document.addEventListener('DOMContentLoaded', function(){
        const div=document.querySelector('.container');
        const printWindow = window.open('', '', 'width=800,height=600');
        printWindow.document.write(`<html><head><title>Print Receipt</title>
        <style> 
        .container{
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }
        .card{
            width: 400px;
            padding:20px 20px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .card-header{
            font-size: 1.5em;
            margin-bottom: 10px;
        }
        .card .form-group{
            width: 100%;
            display: flex;
            flex-direction: column;
            margin-bottom: 15px;
        }
        
        </style>
        </head><body>${div.outerHTML}</body></html>
        `);
        
        printWindow.document.close();
        printWindow.print();
    });
</script>
<?php include('header.php');  
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $cartid = $_GET['cart_id'] ?? 0;
    $paymentProof = $_FILES['payment_proof'] ?? null;
    $payment_type = $_POST['payment_method'] ?? 'E-Wallet';
    $payment_amount = $_POST['payment_amount'] ?? 0;
    $payment_date = date('Y-m-d H:i:s');

    if ($paymentProof) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $fileName = basename($paymentProof['name']);
        $targetFilePath = $uploadDir . date("Ymd_His") . '_' . $fileName;
        $qry = $conn->prepare("UPDATE cart_id set c_status = ?, payment_amount=?, payment_date=?, payment_type=? where id = ?");
        $qry->bind_param("sdssi", $targetFilePath, $payment_amount, $payment_date, $payment_type, $cartid);
        $qry->execute();
        if (move_uploaded_file($paymentProof['tmp_name'], $targetFilePath)) {
            $msg = $payment_type === 'FTX' ? 'Simulated FTX payment proof uploaded successfully!' : 'Payment proof uploaded successfully!';
            echo "<script>alert('$msg'); window.location.href='payment.php?cart_id=$cartid';</script>";
        } else {
            echo "<script>alert('Failed to upload payment proof. Please try again.'); window.location.href='checkoutList.php?cart_id=$cartid';</script>";
        }
    } else {
        echo "<script>alert('No payment proof uploaded or there was an error. Please try again.'); window.location.href='checkoutList.php?cart_id=$cartid';</script>";
    }
}

$qry=$conn->prepare("SELECT * FROM cart_id where id = ?");
$qry->bind_param("i", $_GET['cart_id']);
$qry->execute();
$result = $qry->get_result();
$row = $result->fetch_assoc();

?>
<div class="container">
    <div class="card">
        <div class="card-header">
            
        </div>
        <div class="card-body">
            <div class="form-group">
                <h2>Receipt No:<?= htmlspecialchars($row['cart_id']) ?></h2>
            </div>
           <div class="form-group">
                <img src="./<?= htmlspecialchars($row['c_status']) ?>" alt="Payment Proof" width="400" height=500 />
           </div>
           <div class="payment-info">
                <p><strong>Payment Amount:</strong> RM<?= number_format($row['payment_amount'], 2) ?></p>
                <p><strong>Payment Date:</strong> <?= date('d M Y, h:i A', strtotime($row['payment_date'])) ?></p>
                <p><strong>Payment Type:</strong> <?= htmlspecialchars($row['payment_type']) ?></p>
           </div>
            
        </div>
    </div>

</div>

<?php include('footer.php'); ?>
script>
    document.addEventListener('DOMContentLoaded', function(){
        const div=document.querySelector('.container');
        const printWindow = window.open('', '', 'width=800,height=600');
        printWindow.document.write(`<html><head><title>Print Receipt</title>
        <style> 
        .container{
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }
        .card{
            width: 400px;
            padding:20px 20px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .card-header{
            font-size: 1.5em;
            margin-bottom: 10px;
        }
        .card .form-group{
            width: 100%;
            display: flex;
            flex-direction: column;
            margin-bottom: 15px;
        }
        
        </style>
        </head><body>${div.outerHTML}</body></html>
        `);
        
        printWindow.document.close();
        printWindow.print();
    });
</script>