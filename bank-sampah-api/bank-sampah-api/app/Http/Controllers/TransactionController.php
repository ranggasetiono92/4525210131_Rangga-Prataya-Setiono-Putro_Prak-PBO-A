<?php

namespace App\Http\Controllers;

use App\Contracts\TransactionRepositoryInterface;
use App\Enums\WasteCategory;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidWasteWeightException;
use App\Exceptions\WasteItemInactiveException;
use App\Services\Calculators\StandardPricingCalculator;
use App\Services\Calculators\SubsidizedEcoPricingCalculator;
use App\Services\WasteBankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class TransactionController extends Controller
{
    public function __construct(
        private readonly WasteBankService $wasteBankService,
        private readonly TransactionRepositoryInterface $transactionRepo
    ) {
    }

    public function deposit(Request $request): JsonResponse
    {
        $input = $request->all();
        if (empty($input['member_id']) || empty($input['items']) || !is_array($input['items'])) {
            return $this->jsonError(
                "Format data tidak valid. Wajib menyertakan 'member_id' dan array 'items'.",
                422
            );
        }

        $strategy = strtolower($input['pricing_strategy'] ?? 'standard');
        $this->wasteBankService->setPricingCalculator(
            $strategy === 'eco'
                ? new SubsidizedEcoPricingCalculator()
                : new StandardPricingCalculator()
        );

        try {
            $deposit = $this->wasteBankService->depositWaste(
                (int) $input['member_id'],
                $input['items']
            );

            return $this->jsonResponse(
                $deposit->toArray(),
                'Setoran sampah berhasil diproses. Saldo nasabah telah diperbarui.',
                201
            );
        } catch (InvalidWasteWeightException $exception) {
            return $this->jsonError($exception->getMessage(), 422, $exception->getContextData());
        } catch (WasteItemInactiveException $exception) {
            return $this->jsonError($exception->getMessage(), 400, $exception->getContextData());
        } catch (Throwable $exception) {
            return $this->jsonError($exception->getMessage(), 400);
        }
    }

    public function withdraw(Request $request): JsonResponse
    {
        $input = $request->all();
        if (empty($input['member_id']) || empty($input['amount'])) {
            return $this->jsonError("Field 'member_id' dan 'amount' wajib diisi.", 422);
        }

        try {
            $withdrawal = $this->wasteBankService->withdrawFunds(
                (int) $input['member_id'],
                (float) $input['amount'],
                $input['withdrawal_method'] ?? 'CASH',
                $input['bank_name'] ?? null,
                $input['account_number'] ?? null,
                $input['notes'] ?? null
            );

            return $this->jsonResponse($withdrawal->toArray(), 'Penarikan dana berhasil diproses.', 201);
        } catch (InsufficientBalanceException $exception) {
            return $this->jsonError($exception->getMessage(), 422, $exception->getContextData());
        } catch (Throwable $exception) {
            return $this->jsonError($exception->getMessage(), 400);
        }
    }

    public function index(): JsonResponse
    {
        $transactions = array_map(
            static fn ($transaction) => $transaction->toArray(),
            $this->transactionRepo->getAll()
        );

        return $this->jsonResponse($transactions, 'Seluruh riwayat transaksi berhasil diambil.');
    }

    public function history(int $memberId): JsonResponse
    {
        $transactions = array_map(
            static fn ($transaction) => $transaction->toArray(),
            $this->transactionRepo->getByMemberId($memberId)
        );

        return $this->jsonResponse($transactions, 'Riwayat transaksi nasabah berhasil diambil.');
    }

    public function simulatePricing(Request $request): JsonResponse
    {
        $input = $request->all();
        if (empty($input['category']) || !isset($input['weight_kg']) || !isset($input['base_price'])) {
            return $this->jsonError("Field 'category', 'weight_kg', dan 'base_price' wajib diisi.", 422);
        }

        try {
            $category = WasteCategory::from(strtolower($input['category']));
            $weight = (float) $input['weight_kg'];
            $basePrice = (float) $input['base_price'];
            $standard = new StandardPricingCalculator();
            $eco = new SubsidizedEcoPricingCalculator();

            $data = [
                'category' => $category->value,
                'category_label' => $category->getLabel(),
                'weight_kg' => $weight,
                'base_price_per_kg' => $basePrice,
                'eco_points_earned' => $category->calculateEcoPoints($weight),
                'standard_scheme' => [
                    'calculator_name' => $standard->getCalculatorName(),
                    'total_price' => $standard->calculatePrice($category, $weight, $basePrice),
                    'description' => $standard->getCalculationDescription($category, $weight, $basePrice),
                ],
                'eco_subsidized_scheme' => [
                    'calculator_name' => $eco->getCalculatorName(),
                    'total_price' => $eco->calculatePrice($category, $weight, $basePrice),
                    'description' => $eco->getCalculationDescription($category, $weight, $basePrice),
                ],
            ];

            return $this->jsonResponse($data, 'Simulasi perbandingan kalkulasi harga berhasil.');
        } catch (Throwable $exception) {
            return $this->jsonError($exception->getMessage(), 400);
        }
    }
}
