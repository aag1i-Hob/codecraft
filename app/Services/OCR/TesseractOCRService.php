<?php

namespace App\Services\OCR;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class TesseractOCRService
{
    private string $tesseractPath;
    private string $lang;

    public function __construct()
    {
        $this->tesseractPath = config('services.tesseract.path', '/usr/bin/tesseract');
        $this->lang          = config('services.tesseract.lang', 'eng+mon');
    }

    /**
     * Extract text from an uploaded image file.
     */
    public function extractTextFromImage(UploadedFile $file): string
    {
        // Store the image temporarily
        $path     = $file->store('ocr_temp', 'local');
        $fullPath = storage_path('app/' . $path);

        try {
            // Preprocess the image for better OCR accuracy
            $processedPath = $this->preprocessImage($fullPath);

            // Run Tesseract
            $text = $this->runTesseract($processedPath);

            return $this->cleanExtractedText($text);

        } finally {
            // Cleanup temp files
            if (file_exists($fullPath)) @unlink($fullPath);
            $processed = $fullPath . '_processed.png';
            if (file_exists($processed)) @unlink($processed);
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * Preprocess image: convert to grayscale, increase contrast.
     */
    private function preprocessImage(string $imagePath): string
    {
        $outputPath = $imagePath . '_processed.png';

        try {
            $manager = new ImageManager(new Driver());
            $image = $manager->read($imagePath);

            // Convert to grayscale and increase contrast for better OCR
            $image->greyscale();

            // Resize if too small (min 300dpi equivalent)
            $width = $image->width();
            if ($width < 1000) {
                $scale = 1000 / $width;
                $image->scale(width: (int) ($width * $scale));
            }

            $image->save($outputPath);
            return $outputPath;

        } catch (\Exception $e) {
            Log::warning('Image preprocessing failed, using original', ['error' => $e->getMessage()]);
            return $imagePath;
        }
    }

    /**
     * Execute Tesseract OCR binary.
     */
    private function runTesseract(string $imagePath): string
    {
        // Build command with PSM 6 (assumes uniform block of text)
        $command = sprintf(
            '%s %s stdout -l %s --psm 6 --oem 3 2>/dev/null',
            escapeshellcmd($this->tesseractPath),
            escapeshellarg($imagePath),
            escapeshellarg($this->lang)
        );

        Log::debug('Running Tesseract', ['command' => $command]);

        $output     = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);

        if ($returnCode !== 0 && empty($output)) {
            throw new \RuntimeException('Tesseract OCR failed. Make sure Tesseract is installed.');
        }

        return implode("\n", $output);
    }

    /**
     * Clean up OCR output: remove excessive whitespace, fix common errors.
     */
    private function cleanExtractedText(string $text): string
    {
        // Remove excessive blank lines
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        // Trim each line
        $lines = array_map('trim', explode("\n", $text));

        // Remove empty lines at start/end
        $lines = array_filter($lines, fn($line) => $line !== '');

        return implode("\n", $lines);
    }

    /**
     * Validate that the image file is suitable for OCR.
     */
    public function validateImage(UploadedFile $file): array
    {
        $errors = [];

        // Check file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/bmp', 'image/tiff'];
        if (!in_array($file->getMimeType(), $allowedTypes)) {
            $errors[] = 'File must be an image (JPG, PNG, WebP, BMP, or TIFF)';
        }

        // Check file size (max 10MB)
        if ($file->getSize() > 10 * 1024 * 1024) {
            $errors[] = 'Image must be smaller than 10MB';
        }

        return $errors;
    }

    /**
     * Check if Tesseract is installed and available.
     */
    public function isAvailable(): bool
    {
        exec($this->tesseractPath . ' --version 2>&1', $output, $returnCode);
        return $returnCode === 0;
    }
}
