<?php

namespace App\Http\Controllers;

use App\Services\CurrencyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CurrencyController extends Controller
{
    public function __construct(
        protected CurrencyService $currencyService
    ) {}

    /**
     * Display the Real-Time Currency Exchange & Converter page.
     */
    public function index(Request $request): View
    {
        $from = strtoupper(trim((string) $request->input('from', 'USD')));
        $to = strtoupper(trim((string) $request->input('to', 'IDR')));
        $amount = is_numeric($request->input('amount')) ? max(0, (float) $request->input('amount')) : 1000.0;

        if (! preg_match('/^[A-Z]{3}$/', $from)) {
            $from = 'USD';
        }
        if (! preg_match('/^[A-Z]{3}$/', $to)) {
            $to = 'IDR';
        }

        $conversion = $this->currencyService->convert($amount, $from, $to);

        return view('currency.index', [
            'amount' => $amount,
            'from' => $from,
            'to' => $to,
            'conversion' => $conversion,
            'featuredCurrencies' => $this->currencyService->getFeaturedCurrencies(),
            'currencyNames' => $this->currencyService->getCurrencyNames(),
        ]);
    }

    /**
     * Return real-time exchange rates for a selected base currency as JSON.
     */
    public function rates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'base' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $base = strtoupper($validated['base'] ?? 'USD');
        $forceRefresh = (bool) ($validated['refresh'] ?? false);

        $payload = $this->currencyService->getRates($base, $forceRefresh);

        return response()->json($payload);
    }

    /**
     * Convert an amount between two currencies in real-time and return JSON.
     */
    public function convert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'from' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'to' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $result = $this->currencyService->convert(
            (float) $validated['amount'],
            strtoupper($validated['from']),
            strtoupper($validated['to']),
            (bool) ($validated['refresh'] ?? false)
        );

        return response()->json($result, $result['status'] === 'unavailable' ? 503 : 200);
    }
}
