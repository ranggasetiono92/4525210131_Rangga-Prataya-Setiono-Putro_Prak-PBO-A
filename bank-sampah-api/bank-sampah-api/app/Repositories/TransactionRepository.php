<?php

namespace App\Repositories;

use App\Contracts\TransactionRepositoryInterface;
use App\Enums\TransactionStatus;
use App\Models\BaseTransaction;
use App\Models\DepositTransaction;
use App\Models\WasteDepositDetail;
use App\Models\WasteItem;
use App\Models\WithdrawalTransaction;
use App\Storage\DatabaseManager;
use PDO;

/**
 * Class TransactionRepository
 * 
 * Implementasi Repository Pattern untuk transaksi setoran dan penarikan.
 */
class TransactionRepository implements TransactionRepositoryInterface
{
    private PDO $db;
    private WasteItemRepository $wasteItemRepo;

    public function __construct(?PDO $db = null, ?WasteItemRepository $wasteItemRepo = null)
    {
        $this->db = $db ?? DatabaseManager::getConnection();
        $this->wasteItemRepo = $wasteItemRepo ?? new WasteItemRepository($this->db);
    }

    public function findById(int $id): ?BaseTransaction
    {
        $stmt = $this->db->prepare("SELECT * FROM transactions WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateTransaction($row) : null;
    }

    public function findByCode(string $code): ?BaseTransaction
    {
        $stmt = $this->db->prepare("SELECT * FROM transactions WHERE transaction_code = ?");
        $stmt->execute([$code]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateTransaction($row) : null;
    }

    /**
     * @return BaseTransaction[]
     */
    public function getByMemberId(int $memberId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM transactions WHERE member_id = ? ORDER BY id DESC");
        $stmt->execute([$memberId]);

        $transactions = [];
        while ($row = $stmt->fetch()) {
            $transactions[] = $this->hydrateTransaction($row);
        }
        return $transactions;
    }

    /**
     * @return BaseTransaction[]
     */
    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM transactions ORDER BY id DESC");
        $transactions = [];
        while ($row = $stmt->fetch()) {
            $transactions[] = $this->hydrateTransaction($row);
        }
        return $transactions;
    }

    public function saveDeposit(DepositTransaction $deposit): DepositTransaction
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO transactions (
                    transaction_code, type, member_id, amount,
                    total_weight_kg, total_eco_points, status, created_at
                ) VALUES (?, 'DEPOSIT', ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $deposit->getTransactionCode(),
                $deposit->getMemberId(),
                $deposit->getAmount(),
                $deposit->getTotalWeightKg(),
                $deposit->getTotalEcoPoints(),
                $deposit->getStatus()->value,
                $deposit->getCreatedAt(),
            ]);
            $transId = (int) $this->db->lastInsertId();
            $deposit->setId($transId);

            // Simpan detail rincian sampah (Komposisi)
            $stmtDetail = $this->db->prepare("
                INSERT INTO transaction_details (
                    transaction_id, waste_item_id, weight_in_kg, price_per_kg, subtotal, eco_points
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($deposit->getDetails() as $detail) {
                $stmtDetail->execute([
                    $transId,
                    $detail->getWasteItem()->getId(),
                    $detail->getWeightInKg(),
                    $detail->getPricePerKg(),
                    $detail->getSubtotal(),
                    $detail->getEcoPoints(),
                ]);
                $detail->setId((int) $this->db->lastInsertId());
                $detail->setDepositTransactionId($transId);
            }

            $this->db->commit();
            return $deposit;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function saveWithdrawal(WithdrawalTransaction $withdrawal): WithdrawalTransaction
    {
        $stmt = $this->db->prepare("
            INSERT INTO transactions (
                transaction_code, type, member_id, amount,
                withdrawal_method, bank_name, account_number, notes, status, created_at
            ) VALUES (?, 'WITHDRAWAL', ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $withdrawal->getTransactionCode(),
            $withdrawal->getMemberId(),
            $withdrawal->getAmount(),
            $withdrawal->getWithdrawalMethod(),
            $withdrawal->getBankName(),
            $withdrawal->getAccountNumber(),
            $withdrawal->getNotes(),
            $withdrawal->getStatus()->value,
            $withdrawal->getCreatedAt(),
        ]);
        $withdrawal->setId((int) $this->db->lastInsertId());

        return $withdrawal;
    }

    private function hydrateTransaction(array $row): BaseTransaction
    {
        $status = TransactionStatus::from($row['status']);

        if ($row['type'] === 'DEPOSIT') {
            $deposit = new DepositTransaction(
                (int) $row['id'],
                $row['transaction_code'],
                (int) $row['member_id'],
                (float) $row['amount'],
                (float) ($row['total_weight_kg'] ?? 0.0),
                (int) ($row['total_eco_points'] ?? 0),
                $status,
                $row['created_at']
            );

            // Ambil rincian detail setoran
            $stmt = $this->db->prepare("SELECT * FROM transaction_details WHERE transaction_id = ?");
            $stmt->execute([$row['id']]);
            $details = [];

            while ($detRow = $stmt->fetch()) {
                $wasteItem = $this->wasteItemRepo->findById((int) $detRow['waste_item_id']);
                if ($wasteItem !== null) {
                    $details[] = new WasteDepositDetail(
                        (int) $detRow['id'],
                        (int) $row['id'],
                        $wasteItem,
                        (float) $detRow['weight_in_kg'],
                        (float) $detRow['price_per_kg'],
                        (float) $detRow['subtotal'],
                        (int) $detRow['eco_points']
                    );
                }
            }

            $deposit->setDetails($details);
            return $deposit;
        } else {
            return new WithdrawalTransaction(
                (int) $row['id'],
                $row['transaction_code'],
                (int) $row['member_id'],
                (float) $row['amount'],
                $row['withdrawal_method'] ?? 'CASH',
                $row['bank_name'] ?? null,
                $row['account_number'] ?? null,
                $row['notes'] ?? null,
                $status,
                $row['created_at']
            );
        }
    }
}
