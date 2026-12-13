<?php

if (! function_exists('cedi')) {
    function cedi($amount): string
    {
        return 'GH₵ '.number_format((float) $amount, 2);
    }
}
