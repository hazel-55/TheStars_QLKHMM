
<?php

$matKhau = '123456';

$matKhauHash = password_hash($matKhau, PASSWORD_DEFAULT);

echo "<h3>Mat khau da tao:</h3>";
echo "<textarea rows='5' cols='100'>";
echo htmlspecialchars($matKhauHash);
echo "</textarea>";

?>
