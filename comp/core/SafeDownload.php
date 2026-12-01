<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Date:    2026-12-01 19:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/SafeDownload.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\core;

/**
 * Fetch a file from an address a person typed in, without letting that address reach our own network.
 * https only, the name must resolve to public addresses only ( nothing private, loopback or link-local ), and the
 * connection is pinned to the address that was checked ( so the name can not change its answer between the check and the
 * fetch ). No redirects are followed, the size and the time are capped.
 */
final class SafeDownload
{
    private const TIMEOUT = 10;

    /**
     * @param      string  $url        the address, https://...
     * @param      int     $max_bytes  give up beyond this
     *
     * @return     string  the body
     *
     * @throws     \RuntimeException  with a message that is fine to show the person
     */
    public static function get(string $url, int $max_bytes): string
    {
        $parts = parse_url($url);
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || ($parts['port'] ?? 443) !== 443) {
            throw new \RuntimeException('Paste a link that starts with https://');
        }
        $ip = self::publicAddress($parts['host']);

        $body = '';
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RESOLVE => [$parts['host'] . ':443:' . $ip],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_USERAGENT => 'HomeRecipePlanner/1.0',
            CURLOPT_HTTPHEADER => ['Accept: image/*'],
            // stop reading the moment it is too big ( returning less than was given aborts the transfer )
            CURLOPT_WRITEFUNCTION => function ($handle, string $chunk) use (&$body, $max_bytes): int {
                $body .= $chunk;
                return strlen($body) > $max_bytes ? 0 : strlen($chunk);
            },
        ]);
        $ok = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($status >= 300 && $status < 400) {
            throw new \RuntimeException('That link redirects. Open it, then paste the direct link to the picture itself.');
        }
        if (strlen($body) > $max_bytes) {
            throw new \RuntimeException('That picture is too big. Pick one under 10 MB.');
        }
        if ($ok === false || $status !== 200) {
            throw new \RuntimeException('That picture could not be fetched from the link.');
        }
        return $body;
    }

    /**
     * One public address for a host name ( or an address typed as the host ), refusing the lot if any answer is not public
     *
     * @throws     \RuntimeException  when it does not resolve or any address is private, loopback, link-local or reserved
     */
    private static function publicAddress(string $host): string
    {
        $host = trim($host, '[]');
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $found = [$host];
        } else {
            $found = [];
            foreach (dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $record) {
                $found[] = $record['ip'] ?? $record['ipv6'] ?? '';
            }
        }
        if (!$found) {
            throw new \RuntimeException('That link could not be found.');
        }
        foreach ($found as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                throw new \RuntimeException('That link points somewhere this site will not fetch from.');
            }
        }
        // an IPv4 address first when there is one: it is the one that always connects
        usort($found, fn($a, $b) => str_contains($a, ':') <=> str_contains($b, ':'));
        return $found[0];
    }
}
