<?php

namespace Gateway\Pay\Manual;

use Gateway\Pay\ApiInterface;

/**
 * 线下付款 / 人工确认
 *
 * 不在线收款, 只向买家展示订单信息与卖家联系方式, 买家线下转账后
 * 由卖家在后台人工确认到账。没有异步通知, 也无法在线校验支付结果。
 *
 * Class Api
 * @package Gateway\Pay\Manual
 */
class Api implements ApiInterface
{
    // 人工确认通道没有异步通知和同步跳转, 这两个地址只为保持与其他驱动一致的写法
    private $url_notify = '';
    private $url_return = '';

    public function __construct($id)
    {
        $this->url_notify = SYS_URL_API . '/pay/notify/' . $id;
        $this->url_return = SYS_URL . '/pay/return/' . $id;
    }

    /**
     * 直接输出线下付款说明页, 不跳转任何支付网关
     *
     * @param array $config 支付渠道配置 (wechat / qq / tip)
     * @param string $order_no 本系统的订单号
     * @param string $subject 商品名称
     * @param string $body 商品介绍
     * @param int $amount_cent 金额/分
     */
    function goPay($config, $order_no, $subject, $body, $amount_cent)
    {
        if (!is_array($config)) {
            $config = [];
        }

        $flag = ENT_QUOTES | ENT_SUBSTITUTE;

        $order_no = htmlspecialchars((string)$order_no, $flag, 'UTF-8');
        $subject = htmlspecialchars((string)$subject, $flag, 'UTF-8');
        $amount = htmlspecialchars(sprintf('%.2f', ((int)$amount_cent) / 100), $flag, 'UTF-8');

        $wechat = isset($config['wechat']) ? trim((string)$config['wechat']) : '';
        $qq = isset($config['qq']) ? trim((string)$config['qq']) : '';
        $tip = isset($config['tip']) ? trim((string)$config['tip']) : '';
        if ($tip === '') {
            $tip = '下单成功，请添加微信/QQ 联系卖家，并发送订单号';
        }

        $wechat = htmlspecialchars($wechat, $flag, 'UTF-8');
        $qq = htmlspecialchars($qq, $flag, 'UTF-8');
        $tip = htmlspecialchars($tip, $flag, 'UTF-8');

        $contact_html = '';
        if ($wechat !== '') {
            $contact_html .= '<div class="contact"><span class="contact-label">微信号</span><span class="contact-value">' . $wechat . '</span></div>';
        }
        if ($qq !== '') {
            $contact_html .= '<div class="contact"><span class="contact-label">QQ</span><span class="contact-value">' . $qq . '</span></div>';
        }
        if ($contact_html === '') {
            $contact_html = '<div class="contact"><span class="contact-value">请联系卖家获取联系方式</span></div>';
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }

        echo <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>订单已提交，等待人工确认</title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0;
        padding: 16px;
        background: #f5f6f8;
        color: #1f2329;
        font: 15px/1.6 -apple-system, BlinkMacSystemFont, "Helvetica Neue", "PingFang SC", "Microsoft YaHei", sans-serif;
        -webkit-text-size-adjust: 100%;
    }
    .card {
        max-width: 480px;
        margin: 0 auto;
        background: #ffffff;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
    }
    .status {
        display: inline-block;
        margin-bottom: 12px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #fff4e5;
        color: #b25e00;
        font-size: 13px;
        font-weight: 600;
    }
    h1 {
        margin: 0 0 16px;
        font-size: 20px;
        line-height: 1.4;
    }
    .row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px solid #eef0f3;
    }
    .row:last-of-type { border-bottom: 0; }
    .row .label { color: #6b7280; flex: none; }
    .row .value {
        text-align: right;
        word-break: break-all;
        font-weight: 500;
    }
    .row .value.amount {
        color: #e4393c;
        font-size: 18px;
        font-weight: 700;
    }
    .notice {
        margin: 18px 0;
        padding: 14px 16px;
        border-radius: 10px;
        background: #fff4e5;
        border: 1px solid #ffd9a8;
        color: #8a4b00;
        font-size: 15px;
        font-weight: 600;
        line-height: 1.7;
    }
    .contact {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-top: 10px;
        padding: 12px 14px;
        border-radius: 10px;
        background: #f2f7ff;
        border: 1px solid #d6e4ff;
    }
    .contact-label { color: #4a5a75; flex: none; }
    .contact-value {
        font-weight: 700;
        word-break: break-all;
        text-align: right;
        user-select: all;
        -webkit-user-select: all;
    }
    .footer {
        margin: 18px 0 0;
        color: #8a919c;
        font-size: 13px;
        line-height: 1.7;
    }
</style>
</head>
<body>
<div class="card">
    <span class="status">等待人工确认</span>
    <h1>{$subject}</h1>

    <div class="row">
        <span class="label">订单号</span>
        <span class="value">{$order_no}</span>
    </div>
    <div class="row">
        <span class="label">商品名称</span>
        <span class="value">{$subject}</span>
    </div>
    <div class="row">
        <span class="label">应付金额</span>
        <span class="value amount">￥{$amount}</span>
    </div>

    <div class="notice">{$tip}</div>

    {$contact_html}

    <p class="footer">本站为线下付款，卖家确认到账后才会发货或开通，请耐心等待。本页面不会自动刷新。</p>
</div>
</body>
</html>
HTML;
        exit;
    }

    /**
     * 人工确认通道没有在线支付回调, 永远返回失败原因
     *
     * @param array $config
     * @param callable $successCallback
     * @return string
     */
    function verify($config, $successCallback)
    {
        return '本通道为人工确认，无在线支付回调';
    }

    /**
     * 线下付款由卖家手动退款
     *
     * @param array $config
     * @param string $order_no
     * @param string $pay_trade_no
     * @param int $amount_cent
     * @return true
     */
    function refund($config, $order_no, $pay_trade_no, $amount_cent)
    {
        return true;
    }
}
