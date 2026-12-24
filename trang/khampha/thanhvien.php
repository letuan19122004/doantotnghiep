<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Xếp hạng & Quyền lợi Thành viên';
$pageDesc = '4 cấp bậc thành viên Lotus Spa — tích lũy chi tiêu tự động, giảm trực tiếp 5% đến 15% khi đặt lịch.';

$tiers = membershipTiers();
$myMembership = null;
if (isCustomerLoggedIn()) {
    $myMembership = getCustomerMembershipInfo($pdo, (int) currentCustomerId());
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Thành viên Lotus', '4 cấp bậc xếp hạng minh bạch — tự động tích lũy chi tiêu và giảm giá trực tiếp khi đặt lịch.', 'tea');
?>
<div class="container pad-page">
    <?php if ($myMembership): ?>
    <div class="member-status-card tier-card-<?= clean($myMembership['code']) ?>" style="margin-bottom:32px">
        <div class="member-status-top">
            <div>
                <p class="eyebrow" style="margin-bottom:4px">Hạng hiện tại của bạn</p>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                    <h2 style="margin:0"><?= clean($myMembership['name']) ?></h2>
                    <span class="tier-badge tier-<?= clean($myMembership['code']) ?>"><?= clean($myMembership['short_name']) ?></span>
                </div>
                <p class="muted" style="margin:6px 0 0">
                    Tổng chi tiêu đã thanh toán: <strong style="color:var(--ink)"><?= formatMoney($myMembership['total_spent']) ?></strong>
                    <?php if ($myMembership['discount_percent'] > 0): ?>
                        · Đang hưởng <strong style="color:var(--primary)">giảm <?= (int) $myMembership['discount_percent'] ?>% tự động</strong>
                    <?php endif; ?>
                </p>
            </div>
            <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold">Đặt lịch dùng ưu đãi</a>
        </div>
        <div class="tier-progress-wrap">
            <div class="tier-progress-head">
                <?php if ($myMembership['next_tier']): ?>
                    <span>Tiến độ lên <strong><?= clean($myMembership['next_tier']['name']) ?></strong> (giảm <?= (int) $myMembership['next_tier']['discount_percent'] ?>%)</span>
                    <span>Còn thiếu <strong><?= formatMoney($myMembership['amount_to_next']) ?></strong></span>
                <?php else: ?>
                    <span>Bạn đang ở <strong>cấp bậc cao nhất</strong> — Lotus Private VIP</span>
                    <strong>100%</strong>
                <?php endif; ?>
            </div>
            <div class="tier-progress-bar">
                <div class="tier-progress-fill" style="width:<?= (int) $myMembership['progress_percent'] ?>%"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="section-head" style="margin-bottom:28px">
        <p class="eyebrow">4 Cấp bậc thành viên</p>
        <h2>Ưu đãi tăng dần theo từng hạng</h2>
        <p>Hệ thống tự động nâng hạng dựa trên tổng chi tiêu đã thanh toán (dịch vụ lẻ &amp; gói liệu trình) và áp dụng giảm giá ngay ở bước đặt lịch.</p>
    </div>

    <div class="member-grid member-grid-4">
        <?php foreach ($tiers as $t):
            $isCurrent = $myMembership && $myMembership['code'] === $t['code'];
        ?>
        <article class="member-card <?= !empty($t['featured']) ? 'featured' : '' ?> <?= $isCurrent ? 'is-current-tier' : '' ?>">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px">
                <span class="tier-badge tier-<?= clean($t['code']) ?>">Level <?= (int) $t['level'] ?></span>
                <?php if ($isCurrent): ?>
                    <span class="badge badge-confirmed">Hạng của bạn</span>
                <?php elseif (!empty($t['featured'])): ?>
                    <span class="badge badge-paid">Phổ biến</span>
                <?php endif; ?>
            </div>
            <h3><?= clean($t['name']) ?></h3>
            <p class="muted" style="font-size:13px;margin-bottom:10px"><?= clean($t['tagline']) ?></p>
            <p class="price" style="margin-bottom:4px">
                <?= $t['discount_percent'] > 0 ? 'Giảm ' . (int) $t['discount_percent'] . '% mọi dịch vụ' : 'Tích lũy miễn phí' ?>
            </p>
            <p class="muted" style="font-size:13px;margin-bottom:16px">
                Điều kiện: <strong><?= $t['min_spent'] > 0 ? 'Từ ' . formatMoney($t['min_spent']) : 'Đăng ký tài khoản' ?></strong>
            </p>
            <ul style="flex:1">
                <?php foreach ($t['perks'] as $item): ?><li><?= clean($item) ?></li><?php endforeach; ?>
            </ul>
            <?php if (isCustomerLoggedIn()): ?>
                <a href="<?= pageUrl('dat-lich.php') ?>" class="<?= $isCurrent || !empty($t['featured']) ? 'btn-gold' : 'btn-secondary' ?>" style="width:100%">
                    <?= $isCurrent ? 'Đặt lịch ngay' : 'Đặt lịch tích lũy' ?>
                </a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/khachhang/dangky.php" class="<?= !empty($t['featured']) ? 'btn-gold' : 'btn-secondary' ?>" style="width:100%">
                    Đăng ký thành viên
                </a>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>

    <p class="text-center muted" style="margin-top:36px">
        Ưu đãi theo hạng thành viên có thể dùng cộng dồn cùng <a href="<?= pageUrl('khampha/quatang.php') ?>" style="color:var(--primary);text-decoration:underline">thẻ quà tặng</a> và mã giảm giá.
    </p>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
