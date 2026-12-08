<?php

namespace WHMCS\Module\Server\VirtFusionDirect;

class ServerResource
{
    public function process($data)
    {
        $server = json_decode(json_encode($data->data), true);

        $traffic = '∞';

        if ($server['settings']['resources']['traffic']) {
            if ($server['settings']['resources']['traffic'] > 0) {
                $traffic = $server['settings']['resources']['traffic'] . ' GB';
            }
        }

        $data = [
            'name' => $server['name'] ?: '-',
            'hostname' => $server['hostname'] ?: '-',
            'memory' => $server['settings']['resources']['memory'] . ' MB',
            'traffic' => $traffic,
            'storage' => $server['settings']['resources']['storage'] . ' GB',
            'cpu' => $server['settings']['resources']['cpuCores'] . ' Core(s)',
            'primaryNetwork' => [
                'ipv4' => ['-'],
                'ipv4Unformatted' => [],
                'ipv6' => ['-'],
                'ipv6Unformatted' => [],
            ]
        ];

        if (array_key_exists('network', $server)) {
            if (array_key_exists('interfaces', $server['network'])) {
                if (count($server['network']['interfaces'])) {

                    if (count($server['network']['interfaces'][0]['ipv4'])) {
                        $data['primaryNetwork']['ipv4'] = [];
                        foreach ($server['network']['interfaces'][0]['ipv4'] as $ip) {
                            $data['primaryNetwork']['ipv4'][] = $ip['address'];
                        }
                    }

                    if (count($server['network']['interfaces'][0]['ipv6'])) {
                        $data['primaryNetwork']['ipv6'] = [];
                        foreach ($server['network']['interfaces'][0]['ipv6'] as $ip) {
                            $data['primaryNetwork']['ipv6'][] = $ip['subnet'] . '/' . $ip['cidr'];
                        }
                    }
                }
            }
        }

        /**
         * ZenexCloud: extra fields for the client UI (status + live usage when remoteState is present).
         */
        $res = $server['settings']['resources'] ?? [];
        $data['specs'] = [
            'cpuCores' => (int)($res['cpuCores'] ?? 0),
            'memoryMb' => (int)($res['memory'] ?? 0),
            'storageGb' => (int)($res['storage'] ?? 0),
            'trafficGb' => (int)($res['traffic'] ?? 0),
        ];
        $data['os'] = $server['qemuAgent']['os']['name'] ?? ($server['os']['templateName'] ?? '-');
        $data['status'] = [
            'state' => null,
            'running' => null,
            'suspended' => !empty($server['suspended']),
            'taskActive' => !empty($server['tasks']['active']),
            'build' => strtolower((string)($server['state'] ?? '')),
        ];
        $data['live'] = null;

        if (isset($server['remoteState']) && is_array($server['remoteState'])) {
            $rs = $server['remoteState'];
            $data['status']['state'] = isset($rs['state']) ? (string)$rs['state'] : null;
            $data['status']['running'] = isset($rs['running']) ? (bool)$rs['running'] : null;

            if (!empty($rs['agent']['osinfo']['pretty-name'])) {
                $data['os'] = (string)$rs['agent']['osinfo']['pretty-name'];
            }

            $live = ['cpuPct' => null, 'memUsedPct' => null, 'memUsedMb' => null, 'diskUsedBytes' => null, 'diskTotalBytes' => null, 'trafficBytes' => null];

            if (isset($rs['cpu']) && is_numeric($rs['cpu'])) {
                $live['cpuPct'] = round(min(100, max(0, (float)$rs['cpu'])), 1);
            }

            $mt = isset($rs['memory']['memtotal']) ? (float)$rs['memory']['memtotal'] : 0;
            $ma = isset($rs['memory']['memavailable']) ? (float)$rs['memory']['memavailable'] : null;
            if ($mt > 0 && $ma !== null) {
                $live['memUsedPct'] = round(($mt - $ma) / $mt * 100, 1);
                $live['memUsedMb'] = (int)round(($mt - $ma) / 1024);
            }

            if (!empty($rs['agent']['fsinfo']) && is_array($rs['agent']['fsinfo'])) {
                $used = 0; $total = 0;
                foreach ($rs['agent']['fsinfo'] as $fs) {
                    $mp = (string)($fs['mountpoint'] ?? '');
                    if ($mp === '' || strpos($mp, '/boot') === 0 || !isset($fs['total-bytes'])) {
                        continue;
                    }
                    $used += (float)($fs['used-bytes'] ?? 0);
                    $total += (float)$fs['total-bytes'];
                }
                if ($total > 0) {
                    $live['diskUsedBytes'] = $used;
                    $live['diskTotalBytes'] = $total;
                }
            }

            if (isset($rs['traffic']['total']['total']) && is_numeric($rs['traffic']['total']['total'])) {
                $live['trafficBytes'] = (float)$rs['traffic']['total']['total'];
            }

            $data['live'] = $live;
        }

        $data['primaryNetwork']['ipv4Unformatted'] = $data['primaryNetwork']['ipv4'];
        $data['primaryNetwork']['ipv6Unformatted'] = $data['primaryNetwork']['ipv6'];
        $data['primaryNetwork']['ipv4'] = implode(', ', $data['primaryNetwork']['ipv4']);
        $data['primaryNetwork']['ipv6'] = implode(', ', $data['primaryNetwork']['ipv6']);

        return $data;
    }
}