<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TranscriptionService
{
    /**
     * يرسل الملف الصوتي إلى Groq ويرجّع النص فقط.
     * لا يحفظ أي شيء، ولا يكتب النص في اللوج.
     */
    public function transcribe(UploadedFile $file): string
    {
        $apiKey = config('services.groq.key');
        if (! $apiKey) {
            throw new RuntimeException('Transcription service is not configured.');
        }

        $response = Http::withToken($apiKey)
            ->timeout(120)
            ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
            ->post(rtrim(config('services.groq.url'), '/') . '/audio/transcriptions', [
                'model' => config('services.groq.model'),
                'language' => 'ar',
                'response_format' => 'json',
            ]);

        if (! $response->successful()) {
            // لا نرجع محتوى الرد الخام لأنه قد يحتوي تفاصيل، ونكتفي بالحالة
            throw new RuntimeException('Transcription failed with status ' . $response->status());
        }

        return (string) $response->json('text', '');
    }
}
