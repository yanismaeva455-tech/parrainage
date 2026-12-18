<?php
declare(strict_types=1);
namespace App\Mentoring;
use App\Shared\Kernel\Database;
use App\Shared\Kernel\EventBus;
final class MatchingService {
    private static function interests(mixed $json): array {
        $values = json_decode((string)$json, true);
        if (!is_array($values)) return [];
        $values = array_map(static fn($v) => mb_strtolower(trim((string)$v)), $values);
        return array_values(array_unique(array_filter($values, static fn($v) => $v !== '')));
    }
    private static function jaccard(array $a, array $b): float {
        $union = array_unique(array_merge($a, $b));
        return $union ? count(array_intersect($a, $b)) / count($union) : 0.0;
    }
    public static function run(int $year, ?int $filiere, bool $fallback = false, ?int $actorId = null, string $actorType = 'system'): array {
        if ($year <= 0) throw new \InvalidArgumentException('Campagne invalide.');
        if ($actorType === 'organisateur' && ($filiere === null || $fallback)) throw new \InvalidArgumentException('Un organisateur ne peut attribuer que dans sa filière, sans repli inter-filières.');
        $pdo = Database::connection();
        $lockName = 'parrainage_' . $year;
        $lock = $pdo->prepare('SELECT GET_LOCK(?, 10)'); $lock->execute([$lockName]);
        if ((int)$lock->fetchColumn() !== 1) throw new \RuntimeException('Une attribution est déjà en cours pour ce périmètre. Réessayez.');
        $pdo->beginTransaction();
        try {
            $sql = "SELECT e.*, (SELECT JSON_ARRAYAGG(ci.libelle) FROM etudiant_centres_interet ec JOIN centres_interet ci ON ci.id_centre=ec.id_centre WHERE ec.id_etudiant=e.id_etudiant) AS centres_interet FROM etudiants e LEFT JOIN parrainages p ON p.id_filleul=e.id_etudiant AND p.id_annee=e.id_annee WHERE e.id_annee=? AND e.niveau='L1' AND p.id_parrainage IS NULL";
            $args = [$year];
            if ($filiere !== null) { $sql .= ' AND e.id_filiere=?'; $args[] = $filiere; }
            $sql .= ' ORDER BY e.id_filiere,e.id_etudiant FOR UPDATE';
            $q = $pdo->prepare($sql); $q->execute($args); $mentees = $q->fetchAll();
            $q = $pdo->prepare("SELECT p.id_etudiant,p.id_filiere,(SELECT JSON_ARRAYAGG(ci.libelle) FROM etudiant_centres_interet ec JOIN centres_interet ci ON ci.id_centre=ec.id_centre WHERE ec.id_etudiant=p.id_etudiant) AS centres_interet,(SELECT COUNT(*) FROM parrainages x WHERE x.id_parrain=p.id_etudiant AND x.id_annee=?) AS charge FROM etudiants p WHERE p.id_annee=? AND p.niveau='L2' ORDER BY p.id_etudiant FOR UPDATE");
            $q->execute([$year,$year]); $allMentors = $q->fetchAll();
            $byField = [];
            foreach ($allMentors as $mentor) $byField[(int)$mentor['id_filiere']][] = $mentor;
            $created = 0; $unmatched = 0; $fallbackCount = 0;
            $insert = $pdo->prepare("INSERT INTO parrainages(id_annee,id_parrain,id_filleul,source_attribution,est_repli) VALUES(?,?,?,'auto',?)");
            foreach ($mentees as $mentee) {
                $local = $byField[(int)$mentee['id_filiere']] ?? [];
                $cross = false;
                $candidates = $local;
                if (!$candidates && $filiere === null && $fallback) {
                    $candidates = array_values(array_filter($allMentors, static fn($m) => (int)$m['id_filiere'] !== (int)$mentee['id_filiere']));
                    $cross = true;
                }
                if (!$candidates) { $unmatched++; continue; }
                $minimum = min(array_map(static fn($m) => (int)$m['charge'], $candidates));
                $eligible = array_values(array_filter($candidates, static fn($m) => (int)$m['charge'] === $minimum));
                $menteeInterests = self::interests($mentee['centres_interet']);
                usort($eligible, static function(array $a, array $b) use ($menteeInterests): int {
                    $scoreA = self::jaccard($menteeInterests, self::interests($a['centres_interet']));
                    $scoreB = self::jaccard($menteeInterests, self::interests($b['centres_interet']));
                    if ($scoreA !== $scoreB) return $scoreA < $scoreB ? 1 : -1;
                    $charge = (int)$a['charge'] <=> (int)$b['charge'];
                    return $charge !== 0 ? $charge : ((int)$a['id_etudiant'] <=> (int)$b['id_etudiant']);
                });
                $chosen = $eligible[0];
                $insert->execute([$year,(int)$chosen['id_etudiant'],(int)$mentee['id_etudiant'],$cross ? 1 : 0]);
                // Actualise la charge en mémoire : les L2 déjà choisis ne sont pas surchargés.
                foreach ($allMentors as &$candidate) if ((int)$candidate['id_etudiant'] === (int)$chosen['id_etudiant']) { $candidate['charge'] = (int)$candidate['charge'] + 1; break; }
                unset($candidate);
                foreach ($byField as &$fieldMentors) foreach ($fieldMentors as &$candidate) if ((int)$candidate['id_etudiant'] === (int)$chosen['id_etudiant']) { $candidate['charge'] = (int)$candidate['charge'] + 1; break; }
                unset($candidate, $fieldMentors);
                $created++; if ($cross) $fallbackCount++;
            }
            EventBus::dispatch('AttributionLancee',$year,$actorType,$actorId,['created'=>$created,'unmatched'=>$unmatched,'fallback'=>$fallbackCount]);
            EventBus::dispatch('BinomesGeneres',$year,$actorType,$actorId,['created'=>$created,'unmatched'=>$unmatched,'fallback'=>$fallbackCount]);
            $pdo->commit();
            return ['created'=>$created,'unmatched'=>$unmatched,'fallback'=>$fallbackCount];
        } catch (\Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; } finally { $release=$pdo->prepare('SELECT RELEASE_LOCK(?)'); $release->execute([$lockName]); }
    }
}
