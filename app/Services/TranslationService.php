<?php

// app/Services/TranslationService.php

namespace App\Services;

use Stichoza\GoogleTranslate\GoogleTranslate;

class TranslationService
{
    protected $translator;

    public function __construct()
    {
        $this->translator = new GoogleTranslate();
    }

    public function translate($text, $targetLanguage = 'ar')
    {
        return $this->translator->setClient('gtx')->setSource('en')->setUrl('https://translate.google.co.ma/translate_a/single')->setTarget($targetLanguage)->translate($text);
    }
}
