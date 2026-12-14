<?php

return [

    /*
    |--------------------------------------------------------------------------
    | What counts as "the same" when searching
    |--------------------------------------------------------------------------
    |
    | Each switch folds two spellings that people use interchangeably, so a
    | search for one finds the other. The defaults match how most Arabic
    | users type: they often skip hamzas and dots and never type harakat.
    |
    */

    'normalize' => [
        'diacritics' => true,      // مَدْرَسَة  -> مدرسة
        'tatweel' => true,         // جـــدة    -> جدة
        'alef' => true,            // أ إ آ ٱ   -> ا
        'ta_marbuta' => true,      // ة         -> ه
        'alef_maqsura' => true,    // ى         -> ي
        'hamza_carriers' => true,  // ؤ -> و, ئ -> ي
        'digits' => true,          // ١٢٣       -> 123
        'lowercase' => true,       // Laravel   -> laravel
        'punctuation' => true,     // ، ؛ ؟ . , ! -> space
    ],

    /* Suffix for the shadow columns made by $table->arabicSearchable([...]). */
    'column_suffix' => '_search',

    /* Words shorter than this are ignored in a search (after normalizing). */
    'min_word_length' => 1,

];
