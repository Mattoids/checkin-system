<?php
declare(strict_types=1);

namespace App\Service;

use App\Core\Db;
use App\Model\Activity;
use App\Model\Checkin;

final class ActivityService
{
    private string $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public function generateActId(int $length = 16): string
    {
        $maxAttempts = 10;
        for ($i = 0; $i < $maxAttempts; $i++) {
            $id = '';
            $max = strlen($this->chars) - 1;
            for ($j = 0; $j < $length; $j++) {
                $id .= $this->chars[random_int(0, $max)];
            }
            if (!Activity::findByActId($id)) {
                return $id;
            }
        }
        throw new \RuntimeException('无法生成唯一活动 ID');
    }

    /**
     * 过滤并校验活动数据，返回 ['valid' => bool, 'data' => array, 'errors' => array]
     */
    public function validate(array $input, bool $isUpdate = false): array
    {
        $errors = [];
        $data = [];

        $title = trim($input['title'] ?? '');
        if ($title === '' || mb_strlen($title) > 100) {
            $errors[] = '活动标题不能为空且不超过 100 字';
        }
        $data['title'] = $title;
        $data['description'] = mb_substr(trim($input['description'] ?? ''), 0, 500);

        $teamId = $input['team_id'] ?? null;
        $data['team_id'] = $teamId ? (int) $teamId : null;

        $mode = $input['checkin_mode'] ?? 'once';
        if (!in_array($mode, ['once', 'daily'], true)) {
            $errors[] = '签到模式不正确';
        }
        $data['checkin_mode'] = $mode;
        $data['checkin_times'] = max(0, (int) ($input['checkin_times'] ?? 0));

        $visibility = $input['visibility'] ?? 'signed';
        if (!in_array($visibility, ['signed', 'owner'], true)) {
            $errors[] = '可见范围不正确';
        }
        $data['visibility'] = $visibility;

        $start = $this->normalizeDatetime($input['start_time'] ?? '');
        $end = $this->normalizeDatetime($input['end_time'] ?? '');
        $data['start_time'] = $start;
        $data['end_time'] = $end;

        if ($start && $end && $end <= $start) {
            $errors[] = '结束时间必须晚于开始时间';
        }

        return [
            'valid' => empty($errors),
            'data' => $data,
            'errors' => $errors,
        ];
    }

    private function normalizeDatetime(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $value = str_replace('T', ' ', $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
            $value .= ':00';
        }
        return $value;
    }

    /**
     * 批量创建活动：以第一个活动的起止时间为模板，依次生成后续活动。
     * @param array $baseData validate 返回的数据（需包含 start_time 和 end_time）
     * @param int $count 数量
     * @param bool $autoDefault 第一个是否设为默认并自动切换
     * @return array{success: bool, message: string, act_ids: array}
     */
    public function batchCreate(array $baseData, int $count, bool $autoDefault, array $suffixes = []): array
    {
        if ($count < 2 || $count > 20) {
            return ['success' => false, 'message' => '批量数量应在 2-20 之间', 'act_ids' => []];
        }
        if (empty($baseData['start_time']) || empty($baseData['end_time'])) {
            return ['success' => false, 'message' => '批量创建需要设置第一个活动的开始和结束时间', 'act_ids' => []];
        }
        if ($baseData['team_id'] === null) {
            return ['success' => false, 'message' => '批量创建仅支持团队活动', 'act_ids' => []];
        }

        $start = \DateTime::createFromFormat('Y-m-d H:i:s', $baseData['start_time']);
        $end = \DateTime::createFromFormat('Y-m-d H:i:s', $baseData['end_time']);
        if (!$start || !$end) {
            $start = \DateTime::createFromFormat('Y-m-d H:i', $baseData['start_time']);
            $end = \DateTime::createFromFormat('Y-m-d H:i', $baseData['end_time']);
        }
        if (!$start || !$end) {
            return ['success' => false, 'message' => '时间格式不正确', 'act_ids' => []];
        }

        if ($end <= $start) {
            return ['success' => false, 'message' => '结束时间必须晚于开始时间', 'act_ids' => []];
        }

        $batchId = bin2hex(random_bytes(8));
        $actIds = [];
        $durationSeconds = null;

        for ($i = 1; $i <= $count; $i++) {
            $data = $baseData;
            $data['act_id'] = $this->generateActId();
            $suffix = $suffixes[$i - 1] ?? (string) $i;
            $data['title'] = $baseData['title'] . ' - ' . $suffix;
            $data['start_time'] = $start->format('Y-m-d H:i:s');
            $data['end_time'] = $end->format('Y-m-d H:i:s');
            $data['batch_id'] = $batchId;
            $data['batch_order'] = $i;
            $data['is_default'] = ($autoDefault && $i === 1) ? 1 : 0;

            Activity::create($data);
            $actIds[] = $data['act_id'];

            if ($i < $count) {
                if ($durationSeconds === null) {
                    $durationSeconds = $end->getTimestamp() - $start->getTimestamp();
                }
                $start = clone $end;
                $start->modify('+1 day')->setTime(0, 0, 0);
                $end = clone $start;
                $end->setTimestamp($start->getTimestamp() + $durationSeconds);
            }
        }

        return ['success' => true, 'message' => '批量创建成功', 'act_ids' => $actIds];
    }

    /**
     * 合并活动：source 合并到 target，保留目标活动。
     */
    public function merge(int $sourceId, int $targetId): array
    {
        if ($sourceId === $targetId) {
            return ['success' => false, 'message' => '不能合并到自己'];
        }

        $source = Activity::findById($sourceId);
        $target = Activity::findById($targetId);

        if (!$source || !$target) {
            return ['success' => false, 'message' => '活动不存在'];
        }

        $teamId = $target['team_id'];
        $sourceTeamId = $source['team_id'];

        // 团队活动只能合并到同团队；全网活动只能合并到全网
        if ($teamId !== $sourceTeamId) {
            return ['success' => false, 'message' => '只能合并同一团队或同全网类型的活动'];
        }

        Db::begin();
        try {
            Checkin::merge($sourceId, $targetId, $teamId);

            Db::insert('activity_merges', [
                'source_activity_id' => $sourceId,
                'target_activity_id' => $targetId,
            ]);

            // 被合并的活动标记为已合并（可保留数据，避免破坏历史）
            Activity::update($sourceId, ['is_default' => 0]);

            Db::commit();
            return ['success' => true, 'message' => '合并成功'];
        } catch (\Throwable $e) {
            Db::rollback();
            return ['success' => false, 'message' => '合并失败：' . $e->getMessage()];
        }
    }
}
