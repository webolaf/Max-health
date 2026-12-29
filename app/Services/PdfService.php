<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfService
{
    public function __construct(protected SettingsService $settings) {}

    public function order(Order $order): \Barryvdh\DomPDF\PDF
    {
        $order->loadMissing(['items', 'retailer']);

        return $this->make('pdf.order', ['order' => $order, 'amounts' => $this->amounts($order)], 'RETAILER ORDER');
    }

    /**
     * Rates and totals for the order PDF, from the rate and GST saved on each line when the order
     * was placed. Quantity is the confirmed one once the admin has set it. Null when prices are
     * hidden or no line has a rate (then the PDF shows quantities only).
     *
     * @return array{lines: array<int, array{rate: ?string, amount: ?string}>, subtotal: string, gst: array<string, string>, total: string, unpriced: int}|null
     */
    public function amounts(Order $order): ?array
    {
        if (! $this->settings->bool('show_prices') || $order->items->whereNotNull('rate')->isEmpty()) {
            return null;
        }
        $lines = [];
        $subtotal = '0.00';
        $gst = [];   // "5" => amount, by rate
        foreach ($order->items as $item) {
            if ($item->rate === null) {
                $lines[$item->id] = ['rate' => null, 'amount' => null];

                continue;
            }
            $qty = (string) ($item->confirmed_qty ?? $item->requested_qty);
            $amount = bcmul((string) $item->rate, $qty, 2);
            $lines[$item->id] = ['rate' => (string) $item->rate, 'amount' => $amount];
            $subtotal = bcadd($subtotal, $amount, 2);
            if ($item->gst_rate !== null && bccomp((string) $item->gst_rate, '0', 2) > 0) {
                $key = rtrim(rtrim((string) $item->gst_rate, '0'), '.');
                // Round half up to the paisa
                $tax = bcdiv(bcadd(bcmul($amount, (string) $item->gst_rate, 4), '0.5', 4), '100', 2);
                $gst[$key] = bcadd($gst[$key] ?? '0.00', $tax, 2);
            }
        }
        ksort($gst, SORT_NUMERIC);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'gst' => $gst,
            'total' => array_reduce($gst, fn ($c, $t) => bcadd($c, $t, 2), $subtotal),
            'unpriced' => $order->items->whereNull('rate')->count(),
        ];
    }

    public function report(array $report, array $filters): \Barryvdh\DomPDF\PDF
    {
        return $this->make('pdf.report', ['report' => $report, 'filters' => $filters], strtoupper($report['title']), 'landscape');
    }

    public static function fileName(string $number): string
    {
        return preg_replace('/[^A-Za-z0-9\-_]/', '-', $number).'.pdf';
    }

    protected function make(string $view, array $data, string $docTitle, string $orientation = 'portrait'): \Barryvdh\DomPDF\PDF
    {
        $data += [
            's' => $this->settings,
            'docTitle' => $docTitle,
            'logo' => $this->imageData($this->settings->logoPath()),
            'signature' => $this->imageData($this->settings->privateImagePath('authorised_signature')),
            'stamp' => $this->imageData($this->settings->privateImagePath('company_stamp')),
        ];

        return Pdf::loadView($view, $data)
            ->setPaper('a4', $orientation)
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'DejaVu Sans', 'dpi' => 110]);
    }

    /** Embed images as data URIs so DomPDF never needs filesystem or remote access. */
    protected function imageData(?string $path): ?string
    {
        if (! $path || ! is_file($path)) {
            return null;
        }
        $mime = mime_content_type($path) ?: 'image/png';
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    }
}
