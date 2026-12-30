<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class NotaPreview
{
    /** Bungkus HTML nota jadi respons preview: tanpa tombol, diberi tanda, tidak bisa dicetak. */
    public static function response(string $html): JsonResponse
    {
        $mark = '<style>.no-print,.toolbar{display:none!important}'
            .'.preview-mark{position:fixed;top:40%;left:0;right:0;text-align:center;transform:rotate(-20deg);'
            .'font:bold 34px Arial,sans-serif;color:rgba(200,0,0,.22);pointer-events:none}'
            .'@media screen{html{background:#fff}}@media print{body{display:none}}</style>'
            .'<div class="preview-mark">PREVIEW<br>BELUM DISIMPAN</div>';

        return response()->json(['html' => str_replace('</body>', $mark.'</body>', $html)]);
    }
}