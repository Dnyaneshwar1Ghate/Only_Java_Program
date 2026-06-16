<?php
// होस्टिंगरवरील तुमच्या डेटाबेसची खरी माहिती इथे टाका
$host = "localhost";                 // होस्टिंगरसाठी हे "localhost" असंच राहू द्या
$db_user = "u939956862_register"; // उदा. u123456_user_admin
$db_pass = "Dg@1438#";   // तुम्ही स्टेप १ मध्ये ठेवलेला पासवर्ड
$db_name = "u939956862_users"; // उदा. u123456_login_db

// डेटाबेस कनेक्शन तयार करणे
$conn = new mysqli($host, $db_user, $db_pass, $db_name);

// कनेक्शन चेक करणे
if ($conn->connect_error) {
    die("डेटाबेस कनेक्शन फेल झाले: " . $conn->connect_error);
}
?>