<?php

namespace App\Services\Servers;

use App\Services\Sftp\SftpConnectionFactory;
use RuntimeException;

class NginxDomainDiscovery
{
    private const READ_SERVER_NAMES = <<<'SH'
        if command -v nginx-rc >/dev/null 2>&1; then
            nginx=$(command -v nginx-rc)
        elif [ -x /usr/sbin/nginx-rc ]; then
            nginx=/usr/sbin/nginx-rc
        elif [ -x /RunCloud/Packages/nginx-rc/sbin/nginx ]; then
            nginx=/RunCloud/Packages/nginx-rc/sbin/nginx
        elif [ -x /usr/sbin/nginx ]; then
            nginx=/usr/sbin/nginx
        else
            nginx=$(command -v nginx) || exit 1
        fi
        config=$("$nginx" -T 2>/dev/null) || config=$(sudo -n -- "$nginx" -T 2>/dev/null) || exit 1
        printf '%s\n' "$config" | awk '
            { sub(/#.*/, "") }
            !reading && match($0, /(^|[;{}])[[:space:]]*server_name([[:space:]]+|$)/) {
                $0 = substr($0, RSTART + RLENGTH)
                reading = 1
            }
            reading {
                end = index($0, ";")
                if (end) {
                    print substr($0, 1, end - 1)
                    reading = 0
                } else {
                    print
                }
            }
        '
        SH;

    public function __construct(private SftpConnectionFactory $connections) {}

    /** @return list<string> */
    public function hostnames(string $host): array
    {
        $ssh = $this->connections->connectSsh($host, timeout: 10);

        try {
            $output = $ssh->exec(self::READ_SERVER_NAMES);
            if (! is_string($output) || $ssh->isTimeout() || $ssh->getExitStatus() !== 0) {
                throw new RuntimeException('Could not read NGINX hostnames over SSH. Check that NGINX is installed and the SSH user can run its configuration test.');
            }

            return preg_split('/\s+/', $output, flags: PREG_SPLIT_NO_EMPTY) ?: [];
        } finally {
            $ssh->disconnect();
        }
    }
}
