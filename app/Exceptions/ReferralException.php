<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Kode referral tidak bisa dipakai (tidak ada, tidak berlaku, atau milik pembeli sendiri).
 */
class ReferralException extends RuntimeException {}
