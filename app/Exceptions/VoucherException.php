<?php

namespace App\Exceptions;

use InvalidArgumentException;

/**
 * Voucher tidak bisa dipakai (salah kode, kedaluwarsa, kuota habis, dan lain-lain).
 * Turunan InvalidArgumentException, supaya kode lama yang menangkapnya tetap jalan.
 */
class VoucherException extends InvalidArgumentException {}
