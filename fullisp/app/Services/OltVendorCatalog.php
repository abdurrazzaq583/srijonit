<?php

namespace App\Services;

/**
 * Public product-family research for the vendor labels used by the OLT form.
 * A verified family means a matching OLT technology/model was found in
 * manufacturer documentation; it does not mean its CLI has been validated.
 */
class OltVendorCatalog
{
    private const SOURCES = [
        'ADTRAN' => 'https://www.adtran.com/en/about-us/initiatives/broadband-funding/bead/baba-compliant-products',
        'BDCOM' => 'https://doc.bdcom.cn/training/faq',
        'CALIX' => 'https://www.calix.com/products/platform/intelligent-access/systems/axos-e7-2.html',
        'CDATA' => 'https://www.cdatatec.com/products/cdata-olt/',
        'CORELINK' => 'https://www.corelinknetworks.com/olts/corelink-2-port-epon-olt-1128-compatible',
        'CORTINA' => 'https://www.cortina-access.com/Products/OLT',
        'DASAN' => 'https://dasannetworks.com/sub/sub02_01_02.php?cat_no=0&idx=21&mode=view',
        'DLINK' => 'https://www.dlink.com/-/media/e2e89f281c454c20a95eb639f4ccd686.ashx',
        'FIBERHOME' => 'https://www.fiberhome.com/OLTAN6000xl/20230110/42575.html',
        'GCOM' => 'https://gcom.ge/products/103/f_5ff9811be9402.pdf',
        'HSGQ' => 'https://www.hsgq.com/ru/download.html',
        'HUAWEI' => 'https://carrier.huawei.com/~/media/cnbgv2/download/products/networks/ma5800-en.pdf',
        'NETIS' => 'https://oss.netis-systems.com/file/092334j6HB3H.pdf',
        'NOKIA' => 'https://www.nokia.com/broadband-access/gigabit-fiber/lightspan-fx-fiber-olt/',
        'OPTRONIX' => 'https://www.optronix.in/static/media/OP100P8.ef54914cb8fc0fe9d367.pdf',
        'RAISECOM' => 'https://www.raisecom.com/?page_id=48057&post_type=products',
        'RICHERLINK' => 'https://www.richerlink.com/product_category/olt/',
        'SOLITINE' => 'https://solitine.com/',
        'SYROTECH' => 'https://www.syrotech.com/category/olt',
        'TPLINK_AGINET' => 'https://static.tp-link.com/upload/manual/2024/202408/20240816/1910013514-OLT%20User%20Guide.pdf',
        'UBIQUITI' => 'https://dl.ui.com/ds/uf_gpon.pdf',
        'UTSTARCOM' => 'https://utstar.com/en/olt4610-series-gpon-olt',
        'VSOL' => 'https://www.vsolcn.com/products/olt',
        'ZTE' => 'https://support.zte.com.cn/support/docmap/00000455/en/index.html',
        'ZYXEL' => 'https://www.zyxel.com/service-provider/emea/en/products/fiber-oltsonts?fc=0&page=1&sc=01&t=c',
    ];

    /** @return array<string, array{state:string, models:string, note:string, source:?string}> */
    public function forForm(array $vendorCodes): array
    {
        $catalog = [];

        foreach ($vendorCodes as $code) {
            if ($code === 'GENERIC_TELNET') {
                $catalog[$code] = [
                    'state' => 'generic',
                    'models' => 'No vendor/model identity',
                    'note' => 'Generic commands are only candidates; set the exact device model and firmware before relying on ONU data.',
                    'source' => null,
                ];
                continue;
            }

            if (str_starts_with($code, 'TPLINK_AGINET_')) {
                $vendor = 'TPLINK_AGINET';
                $technology = substr($code, strlen('TPLINK_AGINET_'));
            } else {
                [$vendor, $technology] = array_pad(explode('_', $code, 2), 2, '');
            }
            $item = $this->vendorFamily($vendor);
            $technologyInfo = $item['technology'][$technology] ?? null;

            $catalog[$code] = [
                'state' => $technologyInfo['state'] ?? 'unverified',
                'models' => $technologyInfo['models'] ?? 'No matching model verified',
                'note' => $technologyInfo['note'] ?? 'A matching OLT model was not verified in the public manufacturer sources checked. This is not proof that no such model exists.',
                'source' => self::SOURCES[$vendor] ?? null,
            ];
        }

        return $catalog;
    }

    private function vendorFamily(string $vendor): array
    {
        $verified = static fn (string $models, string $note = '') => ['state' => 'verified', 'models' => $models, 'note' => $note];
        $unverified = static fn (string $note = '') => ['state' => 'unverified', 'models' => 'No matching model verified', 'note' => $note ?: 'No matching OLT model was verified in the public manufacturer sources checked. This is not proof that no such model exists.'];

        return match ($vendor) {
            'ADTRAN' => ['technology' => [
                'EPON' => $verified('SDX6210-4 (10G-EPON OLT)', 'This is 10G-EPON; do not assume the CLI matches 1G EPON models.'),
                'GPON' => $verified('SDX6020-48, SDX6010-16; model-specific'),
            ]],
            'BDCOM' => ['technology' => [
                'EPON' => $verified('EPON OLT families; official FAQ documents EPON ONU optical/status commands'),
                'GPON' => $verified('GPON OLT families; official FAQ documents GPON ONU optical/status commands'),
            ]],
            'CALIX' => ['technology' => ['GPON' => $verified('E-Series / AXOS OLT families') , 'EPON' => $unverified()]],
            'CDATA' => ['technology' => [
                'EPON' => $verified('FD1304S, FD1304E'),
                'GPON' => $verified('FD1601/1602/1604/1608/1616 families'),
            ]],
            'CORELINK' => ['technology' => [
                'EPON' => ['state' => 'ambiguous', 'models' => 'C2000G0/G1/G2 listing titled 2-port EPON OLT', 'note' => 'The same manufacturer listing has conflicting EPON/GPON port specifications; confirm the exact model before choosing a driver.'],
                'GPON' => ['state' => 'ambiguous', 'models' => 'C2000G0/G1/G2 listing is internally inconsistent', 'note' => 'The manufacturer listing mixes EPON title and GPON specification fields; exact GPON capability is not established.'],
            ]],
            'CORTINA' => ['technology' => [
                'EPON' => ['state' => 'platform', 'models' => 'EPON OLT SoC/SDK for OEM products', 'note' => 'Cortina is documented as a chipset/SDK provider. The OEM that builds the complete OLT defines the CLI.'],
                'GPON' => ['state' => 'unverified', 'models' => 'No standalone OLT model verified', 'note' => 'Cortina public OLT material describes EPON SoCs/SDKs, not a branded GPON OLT CLI.'],
            ]],
            'DASAN' => ['technology' => ['GPON' => $verified('V8240, V5816XC and related GPON OLT families'), 'EPON' => $unverified()]],
            'DLINK' => ['technology' => ['GPON' => $verified('D-Link fiber access products include GPON OLT'), 'EPON' => $unverified()]],
            'ECOM', 'GXCOM', 'NETLINK', 'TBS' => ['technology' => ['EPON' => $unverified(), 'GPON' => $unverified()]],
            'FIBERHOME' => ['technology' => [
                'EPON' => $verified('AN6000 supports EPON / 10G-EPON'),
                'GPON' => $verified('AN6000 supports GPON and combo PON'),
            ]],
            'GCOM' => ['technology' => ['EPON' => $verified('Official EPON OLT manual found'), 'GPON' => $unverified()]],
            'HSGQ' => ['technology' => ['EPON' => $verified('E04/E08 EPON OLT families'), 'GPON' => $verified('G01/G02/G04L/G08L/G16L GPON OLT families')]],
            'HUAWEI' => ['technology' => [
                'EPON' => $verified('MA5800 supports 10G-EPON; check board and card model', 'The listed EPON capability is 10G-EPON on supported boards; exact board and firmware matter.'),
                'GPON' => $verified('MA5800 GPON/Flex-PON product family'),
            ]],
            'KINGTYPE' => ['technology' => ['EPON' => $unverified(), 'GPON' => $unverified('Public results found ONU products and reseller OLT listings, but no official OLT model/CLI documentation.')]],
            'NETIS' => ['technology' => [
                'EPON' => $verified('Manufacturer catalog lists EPON OLT families; one model row has inconsistent specs'),
                'GPON' => $verified('Manufacturer catalog lists GPON OLT families; confirm exact model because one catalog row conflicts'),
            ]],
            'NOKIA' => ['technology' => [
                'GPON' => $verified('7360 ISAM FX / Lightspan FX'),
                'EPON' => $verified('7360 ISAM FX supports EPON with DPoE on model/configuration-specific deployments'),
            ]],
            'OPTICTIMES' => ['technology' => [
                'EPON' => $unverified('Public results found Optictimes ONU/ONT product documents, but no manufacturer OLT model or OLT CLI manual.'),
                'GPON' => $unverified('Public results found Optictimes ONU/ONT product documents, but no manufacturer OLT model or OLT CLI manual.'),
            ]],
            'OPTRONIX' => ['technology' => [
                'EPON' => $verified('OP-100P8 Layer 3 8-port EPON OLT'),
                'GPON' => $unverified('GPON ONT/dual-mode products were found; no GPON OLT model was verified.'),
            ]],
            'RAISECOM' => ['technology' => ['GPON' => $verified('ISCOM6810, ISCOM6800E GPON OLT families'), 'EPON' => $unverified()]],
            'RICHERLINK' => ['technology' => ['EPON' => $verified('RL8004ES family'), 'GPON' => $verified('RL8004GL family')]],
            'SOLITINE' => ['technology' => ['EPON' => $verified('SOL1004 / SOL1008 families'), 'GPON' => $verified('SOL2001 / SOL2004 / SOL2008 families')]],
            'SYROTECH' => ['technology' => ['EPON' => $verified('SY-GOPON / SY-GEPON OLT families'), 'GPON' => $verified('SY-GPON-1/2/4/8/16OLT families')]],
            'TPLINK_AGINET' => ['technology' => ['GPON' => $verified('DS-P7001-08 GPON OLT'), 'EPON' => $unverified()]],
            'UBIQUITI' => ['technology' => ['GPON' => $verified('UF-OLT 4-port and 8-port GPON'), 'EPON' => $unverified()]],
            'UTSTARCOM' => ['technology' => ['GPON' => $verified('OLT4610 series (4/8/16 GPON ports)'), 'EPON' => $unverified()]],
            'VSOL' => ['technology' => ['EPON' => $verified('Official product catalog lists EPON OLT series'), 'GPON' => $verified('Official product catalog lists GPON OLT series')]],
            'ZTE' => ['technology' => ['EPON' => $verified('ZXA10 EPON OLT families'), 'GPON' => $verified('ZXA10 C300/C320 GPON OLT families')]],
            'ZYXEL' => ['technology' => ['GPON' => $verified('SDA3016SS / SDA3032SS and GPON OLT families'), 'EPON' => $verified('SDA3016SS / SDA3032SS whitebox family lists EPON capability')]],
            default => ['technology' => []],
        };
    }
}
