<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../model/donnations/Donation.php';

class DonationController {
    /**
     * Explicit JOIN: Donation.campaign_id = Campaign.id
     */
    public function listDonations(): array {
        $db = Config::getConnexion();
        $sql = "
            SELECT d.*,
                   c.title AS campaign_title,
                   c.category_badge AS campaign_badge,
                   c.target_amount AS campaign_target,
                   u.full_name AS donor_name,
                   u.avatar_color AS donor_color
            FROM donations d
            INNER JOIN campaigns c ON d.campaign_id = c.id
            LEFT JOIN users u ON d.user_id = u.id
            ORDER BY d.donation_date DESC
        ";
        return $db->query($sql)->fetchAll();
    }

    public function getDonationById(int $id): ?array {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            SELECT d.*, c.title AS campaign_title, u.full_name AS donor_name
            FROM donations d
            INNER JOIN campaigns c ON d.campaign_id = c.id
            LEFT JOIN users u ON d.user_id = u.id
            WHERE d.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Keeps campaigns.collected_amount consistent with verified donations */
    private function adjustCollected(PDO $db, int $campaignId, float $delta): void {
        $stmt = $db->prepare("UPDATE campaigns SET collected_amount = GREATEST(collected_amount + :delta, 0) WHERE id = :cid");
        $stmt->execute(['delta' => $delta, 'cid' => $campaignId]);
    }

    public function addDonation(Donation $donation): bool {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO donations (campaign_id, user_id, amount, payment_method, message, is_anonymous, status)
                VALUES (:campaign_id, :user_id, :amount, :payment_method, :message, :is_anonymous, :status)
            ");
            $stmt->execute([
                'campaign_id' => $donation->getCampaignId(),
                'user_id' => $donation->getUserId(),
                'amount' => $donation->getAmount(),
                'payment_method' => $donation->getPaymentMethod(),
                'message' => $donation->getMessage(),
                'is_anonymous' => $donation->getIsAnonymous(),
                'status' => $donation->getStatus()
            ]);
            if ($donation->getStatus() === 'Verified') {
                $this->adjustCollected($db, $donation->getCampaignId(), $donation->getAmount());
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function updateDonation(Donation $donation, int $id): bool {
        $old = $this->getDonationById($id);
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                UPDATE donations SET
                    campaign_id = :campaign_id,
                    amount = :amount,
                    payment_method = :payment_method,
                    message = :message,
                    is_anonymous = :is_anonymous,
                    status = :status
                WHERE id = :id
            ");
            $stmt->execute([
                'campaign_id' => $donation->getCampaignId(),
                'amount' => $donation->getAmount(),
                'payment_method' => $donation->getPaymentMethod(),
                'message' => $donation->getMessage(),
                'is_anonymous' => $donation->getIsAnonymous(),
                'status' => $donation->getStatus(),
                'id' => $id
            ]);
            if ($old && $old['status'] === 'Verified') {
                $this->adjustCollected($db, (int)$old['campaign_id'], -(float)$old['amount']);
            }
            if ($donation->getStatus() === 'Verified') {
                $this->adjustCollected($db, $donation->getCampaignId(), $donation->getAmount());
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function deleteDonation(int $id): bool {
        $old = $this->getDonationById($id);
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("DELETE FROM donations WHERE id = :id");
            $stmt->execute(['id' => $id]);
            if ($old && $old['status'] === 'Verified') {
                $this->adjustCollected($db, (int)$old['campaign_id'], -(float)$old['amount']);
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
?>
