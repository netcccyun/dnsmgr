<?php

namespace app\lib\acme;

/** The certificate key (not the ACME account key) must survive finalize retries. */
interface ResumableOrderKey
{
    public const FIELD = '_dnsmgr_finalize_key';

    public function getOrderPrivateKey(array $order, $keytype, $keysize): string;
}
