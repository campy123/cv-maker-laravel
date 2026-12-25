<?php

namespace App\Support;

/** Canonical stored template identifiers and their PDF view mapping. */
final class ResumeTemplates
{
    /** @var list<string> */
    public const SUPPORTED = ['modern', 'professional', 'ats', 'executive'];

    /** @var array<string, string> */
    private const PDF_VIEWS = [
        'modern' => 'modern',
        'professional' => 'professional',
        'ats' => 'ats',
        // Historical `executive` selections remain stored unchanged and use
        // the professional PDF layout until a dedicated executive view exists.
        'executive' => 'professional',
    ];

    /** @return list<string> */
    public static function supported(): array
    {
        return self::SUPPORTED;
    }

    public static function pdfView(string $template): ?string
    {
        return self::PDF_VIEWS[$template] ?? null;
    }
}
