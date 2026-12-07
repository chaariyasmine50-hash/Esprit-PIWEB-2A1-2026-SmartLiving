<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../model/donnations/Campaign.php';

class CampaignController {
    public function listCampaigns(): array {
        $db = Config::getConnexion();
        $sql = "
            SELECT c.*,
                   COUNT(d.id) AS donors_count,
                   COALESCE(SUM(CASE WHEN d.status = 'Verified' THEN d.amount ELSE 0 END), 0) AS synced_collected
            FROM campaigns c
            LEFT JOIN donations d ON d.campaign_id = c.id
            GROUP BY c.id
            ORDER BY c.id DESC
        ";
        return $db->query($sql)->fetchAll();
    }

    public function getCampaignById(int $id): ?array {
        $db = Config::getConnexion();
        $stmt = $db->prepare("SELECT * FROM campaigns WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function addCampaign(Campaign $campaign): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            INSERT INTO campaigns (title, description, target_amount, collected_amount, start_date, end_date, status, category_badge)
            VALUES (:title, :description, :target_amount, :collected_amount, :start_date, :end_date, :status, :category_badge)
        ");
        return $stmt->execute([
            'title' => $campaign->getTitle(),
            'description' => $campaign->getDescription(),
            'target_amount' => $campaign->getTargetAmount(),
            'collected_amount' => $campaign->getCollectedAmount(),
            'start_date' => $campaign->getStartDate(),
            'end_date' => $campaign->getEndDate(),
            'status' => $campaign->getStatus(),
            'category_badge' => $campaign->getCategoryBadge()
        ]);
    }

    public function updateCampaign(Campaign $campaign, int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            UPDATE campaigns SET
                title = :title,
                description = :description,
                target_amount = :target_amount,
                collected_amount = :collected_amount,
                start_date = :start_date,
                end_date = :end_date,
                status = :status,
                category_badge = :category_badge
            WHERE id = :id
        ");
        return $stmt->execute([
            'title' => $campaign->getTitle(),
            'description' => $campaign->getDescription(),
            'target_amount' => $campaign->getTargetAmount(),
            'collected_amount' => $campaign->getCollectedAmount(),
            'start_date' => $campaign->getStartDate(),
            'end_date' => $campaign->getEndDate(),
            'status' => $campaign->getStatus(),
            'category_badge' => $campaign->getCategoryBadge(),
            'id' => $id
        ]);
    }

    public function deleteCampaign(int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("DELETE FROM campaigns WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
?>
