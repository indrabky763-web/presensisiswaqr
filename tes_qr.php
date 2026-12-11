<?php

require_once 'qrcode/qrlib.php';

if(class_exists('QRcode')){
    echo "Library QRCode berhasil dimuat";
}else{
    echo "Class QRcode tidak ditemukan";
}