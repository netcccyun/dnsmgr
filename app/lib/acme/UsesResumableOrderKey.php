<?php

namespace app\lib\acme;

trait UsesResumableOrderKey
{
    public function getOrderPrivateKey(array $order, $keytype, $keysize): string
    {
        if (!empty($order[ResumableOrderKey::FIELD])) {
            return $order[ResumableOrderKey::FIELD];
        }

        return $keytype == 'ECC'
            ? $this->ac->generateECKey($keysize ?: '384')
            : $this->ac->generateRSAKey($keysize ?: '2048');
    }
}
