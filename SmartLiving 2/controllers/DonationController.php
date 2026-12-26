<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/DonationModel.php';
require_once __DIR__ . '/AuthController.php';

/**
 * DonationController - donations of the citizens (Campaign 1 --- * Donation).
 *
 * Rules:
 *  - only to an active campaign that has not ended;
 *  - money: 1 to 10 000 DT (2 decimals); items: a whole number from 1 to 500;
 *  - green points: 1 point per 10 DT, or 2 points per item (max 50 points per donation).
 */
class DonationController
{
    private PDO $db;
    private AuthController $auth;

    public const MAX_POINTS = 50;

    private const SELECT = 'SELECT d.*, u.first_name, u.last_name, c.title AS campaign_title, c.type AS campaign_type
        FROM donation d JOIN users u ON u.id = d.user_id JOIN campaign c ON c.id = d.campaign_id';

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    /** @return DonationModel[] */
    public function getByCampaign(int $campaignId, int $limit = 0): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE d.campaign_id = :c ORDER BY d.donated_at DESC, d.id DESC' . ($limit > 0 ? ' LIMIT ' . $limit : ''));
        $stmt->execute(['c' => $campaignId]);
        return array_map(fn(array $r) => DonationModel::fromArray($r), $stmt->fetchAll());
    }

    /** @return DonationModel[] */
    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE d.user_id = :u ORDER BY d.donated_at DESC, d.id DESC');
        $stmt->execute(['u' => $userId]);
        return array_map(fn(array $r) => DonationModel::fromArray($r), $stmt->fetchAll());
    }

    public static function pointsFor(string $type, float $amount): int
    {
        $points = $type === 'money' ? (int) floor($amount / 10) : (int) $amount * 2;
        return min(self::MAX_POINTS, $points);
    }

    /** @return array{0: string[], 1: int} [errors, points won] */
    public function donate(int $campaignId, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return [["Invalid security token. Please try again."], 0];
        }
        $amount  = trim((string) ($post['amount'] ?? ''));
        $message = trim((string) ($post['message'] ?? ''));

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT type, status, end_date FROM campaign WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $campaignId]);
            $c = $stmt->fetch();
            if (!$c) {
                throw new RuntimeException("Campaign not found.");
            }
            if ($c['status'] !== 'active' || $c['end_date'] < date('Y-m-d')) {
                throw new RuntimeException("This campaign is closed: it does not accept donations anymore.");
            }
            if ($c['type'] === 'money') {
                if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $amount) || (float) $amount < 1 || (float) $amount > 10000) {
                    throw new RuntimeException("The amount must be between 1 and 10 000 DT.");
                }
            } elseif (!preg_match('/^\d{1,3}$/', $amount) || (int) $amount < 1 || (int) $amount > 500) {
                throw new RuntimeException("The number of items must be a whole number between 1 and 500.");
            }
            if (mb_strlen($message) > 255) {
                throw new RuntimeException("The message must contain at most 255 characters.");
            }
            $this->db->prepare('INSERT INTO donation (amount, message, is_anonymous, campaign_id, user_id) VALUES (:a, :m, :anon, :c, :u)')->execute([
                'a' => (float) $amount, 'm' => $message !== '' ? $message : null, 'anon' => isset($post['is_anonymous']) ? 1 : 0, 'c' => $campaignId, 'u' => $userId,
            ]);
            $points = self::pointsFor((string) $c['type'], (float) $amount);
            if ($points > 0) {
                $this->db->prepare('UPDATE users SET points = points + :p WHERE id = :u')->execute(['p' => $points, 'u' => $userId]);
            }
            $this->db->commit();
            return [[], $points];
        } catch (RuntimeException $e) {
            $this->db->rollBack();
            return [[$e->getMessage()], 0];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return [["The donation could not be saved."], 0];
        }
    }
}
