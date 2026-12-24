<?php

namespace App\Support;

use App\Models\CampusInstitution;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

final class CampusInstitutionCatalog
{
    /**
     * @return array<string, array{label: string, description: string, logo: ?string, image?: ?string}>
     */
    public static function all(): array
    {
        if (! Schema::hasTable('campus_institutions')) {
            return self::defaults();
        }

        $query = CampusInstitution::query();

        if (! $query->exists()) {
            return self::defaults();
        }

        return $query
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->mapWithKeys(fn (CampusInstitution $institution): array => [
                $institution->slug => [
                    'label' => $institution->label,
                    'description' => $institution->description,
                    'logo' => $institution->logo_key,
                    'image' => filled($institution->logo_path) && Storage::disk('public')->exists($institution->logo_path)
                        ? Storage::disk('public')->url($institution->logo_path)
                        : null,
                ],
            ])
            ->all();
    }

    /**
     * @return array<string, array{label: string, description: string, logo: string}>
     */
    public static function defaults(): array
    {
        return [
            'ISIPA' => ['label' => 'ISIPA', 'description' => 'Institut Supérieur d’Informatique, Programmation et Analyse · Kinshasa', 'logo' => 'isipa'],
            'Université de Kinshasa (UNIKIN)' => ['label' => 'UNIKIN', 'description' => 'Université de Kinshasa · Kinshasa', 'logo' => 'unikin'],
            'Université Pédagogique Nationale (UPN)' => ['label' => 'UPN', 'description' => 'Université Pédagogique Nationale · Kinshasa', 'logo' => 'upn'],
            'Université Protestante au Congo (UPC)' => ['label' => 'UPC', 'description' => 'Université Protestante au Congo · Kinshasa', 'logo' => 'upc'],
            'Université Catholique du Congo (UCC)' => ['label' => 'UCC', 'description' => 'Université Catholique du Congo · Kinshasa', 'logo' => 'ucc'],
            'Université de Lubumbashi (UNILU)' => ['label' => 'UNILU', 'description' => 'Université de Lubumbashi · Lubumbashi', 'logo' => 'unilu'],
            'Université de Kisangani (UNIKIS)' => ['label' => 'UNIKIS', 'description' => 'Université de Kisangani · Kisangani', 'logo' => 'unikis'],
            'Université de Goma (UNIGOM)' => ['label' => 'UNIGOM', 'description' => 'Université de Goma · Goma', 'logo' => 'unigom'],
            'Institut Supérieur de Commerce de Kinshasa (ISC)' => ['label' => 'ISC-KIN', 'description' => 'Institut Supérieur de Commerce de Kinshasa · Kinshasa', 'logo' => 'isc-kinshasa'],
            'Institut Supérieur des Techniques Appliquées (ISTA)' => ['label' => 'ISTA-KIN', 'description' => 'Institut Supérieur des Techniques Appliquées · Kinshasa', 'logo' => 'ista'],
            'ISAU-KIN' => ['label' => 'ISAU-KIN', 'description' => 'Institut Supérieur d’Architecture et d’Urbanisme · Kinshasa', 'logo' => 'isau-kin'],
            'I.N.B.T.P' => ['label' => 'I.N.B.T.P', 'description' => 'Institut National du Bâtiment et des Travaux Publics · Kinshasa', 'logo' => 'inbtp'],
            'UNISIC' => ['label' => 'UNISIC', 'description' => 'Université des Sciences de l’Information et de la Communication · Kinshasa', 'logo' => 'unisic'],
            'HEC-KIN' => ['label' => 'HEC-KIN', 'description' => 'Haute École de Commerce de Kinshasa · Kinshasa', 'logo' => 'hec-kin'],
            'ISS-KIN' => ['label' => 'ISS-KIN', 'description' => 'Institut Supérieur de Statistique de Kinshasa · Kinshasa', 'logo' => 'iss-kin'],
            'ISAM' => ['label' => 'ISAM', 'description' => 'Institut Supérieur des Arts et Métiers · Kinshasa', 'logo' => 'isam'],
            'ISP-GOMBE' => ['label' => 'ISP-GOMBE', 'description' => 'Institut Supérieur Pédagogique de la Gombe · Kinshasa', 'logo' => 'isp-gombe'],
            'ISTM-KIN' => ['label' => 'ISTM-KIN', 'description' => 'Institut Supérieur des Techniques Médicales de Kinshasa · Kinshasa', 'logo' => 'istm-kin'],
            'ISPT-KIN' => ['label' => 'ISPT-KIN', 'description' => 'Institut Supérieur Pédagogique Technique de Kinshasa · Kinshasa', 'logo' => 'ispt-kin'],
            'ABA-KIN' => ['label' => 'ABA-KIN', 'description' => 'Académie des Beaux-Arts de Kinshasa · Kinshasa', 'logo' => 'aba-kin'],
            'INA' => ['label' => 'INA', 'description' => 'Institut National des Arts · Kinshasa', 'logo' => 'ina'],
            'ISDR-T' => ['label' => 'ISDR-T', 'description' => 'Institut Supérieur de Développement Rural de Tshibashi · Kananga', 'logo' => 'isdr-t'],
            'ISC-LUSHI' => ['label' => 'ISC-LUSHI', 'description' => 'Institut Supérieur de Commerce de Lubumbashi · Lubumbashi', 'logo' => 'isc-lushi'],
            'UMD-MPITO' => ['label' => 'UMD-MPITO', 'description' => 'Université de Mwene-Ditu · Mwene-Ditu', 'logo' => 'umd-mpito'],
            'UNIKI' => ['label' => 'UNIKI', 'description' => 'Université de Kindu · Kindu', 'logo' => 'uniki'],
            'UNIBAND' => ['label' => 'UNIBAND', 'description' => 'Université de Bandundu · Bandundu', 'logo' => 'uniband'],
            'ISTM-BKV' => ['label' => 'ISTM-BKV', 'description' => 'Institut Supérieur des Techniques Médicales de Bukavu · Bukavu', 'logo' => 'istm-bkv'],
            'ISDR-MBK' => ['label' => 'ISDR-MBK', 'description' => 'Institut Supérieur de Développement Rural de Mbandaka · Mbandaka', 'logo' => 'isdr-mbk'],
            'ISC-ILEBO' => ['label' => 'ISC-ILEBO', 'description' => 'Institut Supérieur de Commerce d’Ilebo · Ilebo', 'logo' => 'isc-ilebo'],
            'IBTP-MATADI' => ['label' => 'IBTP-MATADI', 'description' => 'Institut du Bâtiment et des Travaux Publics de Matadi · Matadi', 'logo' => 'ibtp-matadi'],
            'UNIBAC' => ['label' => 'UNIBAC', 'description' => 'Université Baptiste du Congo · Mbandaka', 'logo' => 'unibac'],
            'UNIKOL' => ['label' => 'UNIKOL', 'description' => 'Université de Kolwezi · Kolwezi', 'logo' => 'unikol'],
            'ISTM-BDD' => ['label' => 'ISTM-BDD', 'description' => 'Institut Supérieur des Techniques Médicales de Bandundu · Bandundu', 'logo' => 'istm-bdd'],
            'ISP-MBKA' => ['label' => 'ISP-MBKA', 'description' => 'Institut Supérieur Pédagogique de Mbandaka · Mbandaka', 'logo' => 'isp-mbka'],
            'ISC-BENI' => ['label' => 'ISC-BENI', 'description' => 'Institut Supérieur de Commerce de Beni · Beni', 'logo' => 'isc-beni'],
            'UNILUK' => ['label' => 'UNILUK', 'description' => 'Université Adventiste de Lukanga · Lukanga', 'logo' => 'uniluk'],
            'UPKAN' => ['label' => 'UPKAN', 'description' => 'Université Pédagogique de Kananga · Kananga', 'logo' => 'upkan'],
            'ISTM-KINDU' => ['label' => 'ISTM-KINDU', 'description' => 'Institut Supérieur des Techniques Médicales de Kindu · Kindu', 'logo' => 'istm-kindu'],
            'IBTP-KIS' => ['label' => 'IBTP-KIS', 'description' => 'Institut du Bâtiment et des Travaux Publics de Kisangani · Kisangani', 'logo' => 'ibtp-kis'],
            'ISC-BDD' => ['label' => 'ISC-BDD', 'description' => 'Institut Supérieur de Commerce de Bandundu · Bandundu', 'logo' => 'isc-bdd'],
            'ISP-MATADI' => ['label' => 'ISP-MATADI', 'description' => 'Institut Supérieur Pédagogique de Matadi · Matadi', 'logo' => 'isp-matadi'],
            'UNIKIK' => ['label' => 'UNIKIK', 'description' => 'Université de Kikwit · Kikwit', 'logo' => 'unikik'],
            'UKV-BOMA' => ['label' => 'UKV-BOMA', 'description' => 'Université de Kongo · Boma', 'logo' => 'ukv-boma'],
            'ISTM-KLD' => ['label' => 'ISTM-KLD', 'description' => 'Institut Supérieur de Technique Médicale de Kalenda · Kalenda', 'logo' => 'istm-kld'],
            'ISP-BENI' => ['label' => 'ISP-BENI', 'description' => 'Institut Supérieur Pédagogique de Beni · Beni', 'logo' => 'isp-beni'],
            'ISTM-BENI' => ['label' => 'ISTM-BENI', 'description' => 'Institut Supérieur des Techniques Médicales de Beni · Beni', 'logo' => 'istm-beni'],
            'ISDR-Goma' => ['label' => 'ISDR-Goma', 'description' => 'Institut Supérieur de Développement Rural des Grands-Lacs · Goma', 'logo' => 'isdr-goma'],
            'USB' => ['label' => 'USB', 'description' => 'Université Shalom de Bunia · Bunia', 'logo' => 'usb'],
            'UOR' => ['label' => 'UOR', 'description' => 'Université Officielle de Ruwenzori · Butembo', 'logo' => 'uor'],
            'ISAM-LUBERO' => ['label' => 'ISAM-LUBERO', 'description' => 'Institut Supérieur des Arts et Métiers de Lubero · Lubero', 'logo' => 'isam-lubero'],
            'ISTM-WALIKALE' => ['label' => 'ISTM-WALIKALE', 'description' => 'Institut Supérieur des Techniques Médicales de Walikale · Walikale', 'logo' => 'istm-walikale'],
            'UEPI' => ['label' => 'UEPI', 'description' => 'Université Évangélique pour le Progrès en Ituri · Ituri', 'logo' => 'uepi'],
            'UNIC-GOMA' => ['label' => 'UNIC-GOMA', 'description' => 'Université du CEPROMAD de Goma · Goma', 'logo' => 'unic-goma'],
            'UNIBU' => ['label' => 'UNIBU', 'description' => 'Université de Bunia · Bunia', 'logo' => 'unibu'],
            'UAC' => ['label' => 'UAC', 'description' => 'Université Anglicane du Congo · Goma', 'logo' => 'uac'],
            'UAGO' => ['label' => 'UAGO', 'description' => 'Université Adventiste de Goma · Goma', 'logo' => 'uago'],
            'UCS-GOMA' => ['label' => 'UCS-GOMA', 'description' => 'Université Catholique La Sapientia de Goma · Goma', 'logo' => 'ucs-goma'],
            'ISTS-GOMA' => ['label' => 'ISTS-GOMA', 'description' => 'Institut Supérieur Technique et Social · Goma', 'logo' => 'ists-goma'],
            'ISTAGO' => ['label' => 'ISTAGO', 'description' => 'Institut Supérieur Technique Adventiste de Goma · Goma', 'logo' => 'istago'],
            'ISP-NYIRAGONGO' => ['label' => 'ISP-NYIRAGONGO', 'description' => 'Institut Supérieur Pédagogique de Nyiragongo · Nyiragongo', 'logo' => 'isp-nyiragongo'],
            'ISP-MUHANGI' => ['label' => 'ISP-MUHANGI', 'description' => 'Institut Supérieur Pédagogique de Muhangi · Muhangi', 'logo' => 'isp-muhangi'],
            'ISP-GOMA' => ['label' => 'ISP-GOMA', 'description' => 'Institut Supérieur Pédagogique de Goma · Goma', 'logo' => 'isp-goma'],
            'ISP-GETY' => ['label' => 'ISP-GETY', 'description' => 'Institut Supérieur Pédagogique de Gety · Gety', 'logo' => 'isp-gety'],
            'Institut Supérieur Pédagogique de Bunia' => ['label' => 'ISP-BUNIA', 'description' => 'Institut Supérieur Pédagogique de Bunia · Bunia', 'logo' => 'isp-bunia'],
            'ISP-CECA20-BUNIA' => ['label' => 'ISP-CECA20-BUNIA', 'description' => 'Institut Supérieur Pédagogique CECA 20 · Bunia', 'logo' => 'isp-ceca20-bunia'],
            'ISP-WALIKALE' => ['label' => 'ISP-WALIKALE', 'description' => 'Institut Supérieur Pédagogique de Walikale · Walikale', 'logo' => 'isp-walikale'],
            'ISTM-NYAKUNDE' => ['label' => 'ISTM-NYAKUNDE', 'description' => 'Institut Supérieur des Techniques Médicales de Nyakunde · Nyakunde', 'logo' => 'istm-nyakunde'],
            'ISTM-MASISI' => ['label' => 'ISTM-MASISI', 'description' => 'Institut Supérieur des Techniques Médicales de Masisi · Masisi', 'logo' => 'istm-masisi'],
            'ISTM-BUNIA' => ['label' => 'ISTM-BUNIA', 'description' => 'Institut Supérieur des Techniques Médicales de Bunia · Bunia', 'logo' => 'istm-bunia'],
            'ISTGA' => ['label' => 'ISTGA', 'description' => 'Institut Supérieur des Techniques de Gestion des Affaires de Goma · Goma', 'logo' => 'istga'],
            'ISSIGE-BUNIA' => ['label' => 'ISSIGE-BUNIA', 'description' => 'Institut Supérieur des Sciences Informatiques et de Gestion de Bunia · Bunia', 'logo' => 'issige-bunia'],
            'ISETM-VIRUNGA' => ['label' => 'ISETM-VIRUNGA', 'description' => 'Institut Supérieur d’Enseignement des Techniques Médicales Virunga · Virunga', 'logo' => 'isetm-virunga'],
            'ISTOU-GOMA' => ['label' => 'ISTOU-GOMA', 'description' => 'Institut Supérieur de Tourisme · Goma', 'logo' => 'istou-goma'],
            'ISSNT-GOMA' => ['label' => 'ISSNT-GOMA', 'description' => 'Institut Supérieur de Statistique et de Nouvelles Technologies · Goma', 'logo' => 'issnt-goma'],
            'ISLG-BUNIA' => ['label' => 'ISLG-BUNIA', 'description' => 'Institut Supérieur des Sciences Religieuses Joseph Mukasa · Bunia', 'logo' => 'islg-bunia'],
            'ISMGL-GOMA' => ['label' => 'ISMGL-GOMA', 'description' => 'Institut Supérieur de Management des Grands Lacs · Goma', 'logo' => 'ismgl-goma'],
            'ISDR-BUNIA' => ['label' => 'ISDR-BUNIA', 'description' => 'Institut Supérieur de Développement Rural de Bunia · Bunia', 'logo' => 'isdr-bunia'],
            'ISDKY' => ['label' => 'ISDKY', 'description' => 'Institut Supérieur de Développement et d’Entrepreneuriat de Kyavirimu · Kyavirimu', 'logo' => 'isdky'],
            'ISC-GOMA' => ['label' => 'ISC-GOMA', 'description' => 'Institut Supérieur de Commerce de Goma · Goma', 'logo' => 'isc-goma'],
            'ISESOD-GOMA' => ['label' => 'ISESOD-GOMA', 'description' => 'Institut Supérieur d’Environnement Solidaire et de Développement Durable · Goma', 'logo' => 'isesod-goma'],
            'IBTP-BUNIA' => ['label' => 'IBTP-BUNIA', 'description' => 'Institut du Bâtiment et des Travaux Publics de Bunia · Bunia', 'logo' => 'ibtp-bunia'],
            'ISTM-GOMA' => ['label' => 'ISTM-GOMA', 'description' => 'Institut Supérieur des Techniques Médicales de Goma · Goma', 'logo' => 'istm-goma'],
            'USB-BUNIA' => ['label' => 'USB-BUNIA', 'description' => 'Université Shalom de Bunia · Bunia', 'logo' => 'usb-bunia'],
            'U.O.R' => ['label' => 'U.O.R', 'description' => 'Université Officielle de Ruwenzori · Butembo', 'logo' => 'u-o-r'],
            'U.S.B-BUNIA' => ['label' => 'U.S.B-BUNIA', 'description' => 'Université Shalom · Bunia', 'logo' => 'u-s-b-bunia'],
            'ISTA Ndoluma' => ['label' => 'ISTA Ndoluma', 'description' => 'Institut Supérieur des Techniques Appliquées de Ndoluma · Lubero', 'logo' => 'ista-ndoluma'],
            'UCG Butembo' => ['label' => 'UCG Butembo', 'description' => 'Université Catholique du Graben · Butembo', 'logo' => 'ucg-butembo'],
            'ISC-BUTEMBO' => ['label' => 'ISC-BUTEMBO', 'description' => 'Institut Supérieur de Commerce de Butembo · Butembo', 'logo' => 'isc-butembo'],
            'ULD Butembo' => ['label' => 'ULD Butembo', 'description' => 'Université Libre de Développement de Butembo · Butembo', 'logo' => 'uld-butembo'],
            'ISTM Loyola' => ['label' => 'ISTM Loyola', 'description' => 'Institut Supérieur des Techniques Médicales Loyola · Butembo', 'logo' => 'istm-loyola'],
            'IBTP Butembo' => ['label' => 'IBTP Butembo', 'description' => 'Institut du Bâtiment et des Travaux Publics · Butembo', 'logo' => 'ibtp-butembo'],
            'ISTM Lukanga' => ['label' => 'ISTM Lukanga', 'description' => 'Institut Supérieur des Techniques Médicales de Lukanga · Lukanga', 'logo' => 'istm-lukanga'],
            'ISTA Lukanga' => ['label' => 'ISTA Lukanga', 'description' => 'Institut Supérieur Technique de Lukanga · Lukanga', 'logo' => 'ista-lukanga'],
            'USCM Mulo' => ['label' => 'USCM Mulo', 'description' => 'Université Sainte-Croix de Mulo · Mulo', 'logo' => 'uscm-mulo'],
            'UAC Butembo' => ['label' => 'UAC Butembo', 'description' => 'Université de l’Assomption au Congo · Butembo', 'logo' => 'uac-butembo'],
            'FAB' => ['label' => 'FAB', 'description' => 'Faculté Africaines Bakhita · Butembo', 'logo' => 'fab'],
            'ISDR Kitsumbiro' => ['label' => 'ISDR Kitsumbiro', 'description' => 'Institut Supérieur de Développement Rural de Kitsumbiro · Kitsumbiro', 'logo' => 'isdr-kitsumbiro'],
            'ISEAVF Butembo' => ['label' => 'ISEAVF Butembo', 'description' => 'Institut Supérieur d’Études Agronomiques Vétérinaires et Forestières · Butembo', 'logo' => 'iseavf-butembo'],
            'UEMA Butembo' => ['label' => 'UEMA Butembo', 'description' => 'Université Évangélique de la Mission en Afrique · Butembo', 'logo' => 'uema-butembo'],
            'ISPT Muhangi' => ['label' => 'ISPT Muhangi', 'description' => 'Institut Supérieur Pédagogique et Technique de Muhangi · Muhangi', 'logo' => 'ispt-muhangi'],
            'ULPGL Butembo' => ['label' => 'ULPGL Butembo', 'description' => 'Université Libre des Pays des Grands Lacs · Butembo', 'logo' => 'ulpgl-butembo'],
            'UNIC Butembo' => ['label' => 'UNIC Butembo', 'description' => 'Université du CEPROMAD de Butembo · Butembo', 'logo' => 'unic-butembo'],
            'ISP Kirumba' => ['label' => 'ISP Kirumba', 'description' => 'Institut Supérieur Pédagogique de Kirumba · Kirumba', 'logo' => 'isp-kirumba'],
            'ISCA Butembo' => ['label' => 'ISCA Butembo', 'description' => 'Institut Supérieur de Chimie Appliquée · Butembo', 'logo' => 'isca-butembo'],
            'UDGB Butembo' => ['label' => 'UDGB Butembo', 'description' => 'Université Diviba Gloria · Butembo', 'logo' => 'udgb-butembo'],
            'ISTM Kyondo' => ['label' => 'ISTM Kyondo', 'description' => 'Institut Supérieur des Techniques Médicales de Kyondo · Kyondo', 'logo' => 'istm-kyondo'],
            'ISP Masereka' => ['label' => 'ISP Masereka', 'description' => 'Institut Supérieur Pédagogique de Masereka · Masereka', 'logo' => 'isp-masereka'],
            'UTAB' => ['label' => 'UTAB', 'description' => 'Université Technologique Africaine de Butungera · Butungera', 'logo' => 'utab'],
            'ISTA Butembo' => ['label' => 'ISTA Butembo', 'description' => 'Institut Supérieur des Techniques Appliquées · Butembo', 'logo' => 'ista-butembo'],
            'ISDR Kanyabayonga' => ['label' => 'ISDR Kanyabayonga', 'description' => 'Institut Supérieur de Développement Rural de Kanyabayonga · Kanyabayonga', 'logo' => 'isdr-kanyabayonga'],
            'STM Kayna' => ['label' => 'STM Kayna', 'description' => 'Institut Supérieur des Techniques Médicales de Kayna · Kayna', 'logo' => 'stm-kayna'],
            'ISEAVF Kirumba' => ['label' => 'ISEAVF Kirumba', 'description' => 'Institut Supérieur d’Études Agronomiques Vétérinaires et Forestières · Kirumba', 'logo' => 'iseavf-kirumba'],
            'UCNDK' => ['label' => 'UCNDK', 'description' => 'Université de Conservation de la Nature et de Développement de Kasugho · Kasugho', 'logo' => 'ucndk'],
            'UNIDEC Muhangi' => ['label' => 'UNIDEC Muhangi', 'description' => 'Université de Développement au Congo · Muhangi', 'logo' => 'unidec-muhangi'],
            'UIC Butembo' => ['label' => 'UIC Butembo', 'description' => 'Université Islamique du Congo · Butembo', 'logo' => 'uic-butembo'],
            'ISTAPT Kyavinyonge' => ['label' => 'ISTAPT Kyavinyonge', 'description' => 'Institut Supérieur Technique d’Aquaculture, de Pêche et de Tourisme · Kyavinyonge', 'logo' => 'istapt-kyavinyonge'],
            'UOS' => ['label' => 'UOS', 'description' => 'Université Officielle de Semuliki · Beni', 'logo' => 'uos'],
            'ISC-BUKAVU' => ['label' => 'ISC-BUKAVU', 'description' => 'Institut Supérieur de Commerce de Bukavu · Bukavu', 'logo' => 'isc-bukavu'],
            'UOB' => ['label' => 'UOB', 'description' => 'Université Officielle de Bukavu · Bukavu', 'logo' => 'uob'],
            'ISDR Beni' => ['label' => 'ISDR Beni', 'description' => 'Institut Supérieur de Développement Rural de Beni · Beni', 'logo' => 'isdr-beni'],
            'ISP Oicha' => ['label' => 'ISP Oicha', 'description' => 'Institut Supérieur Pédagogique d’Oicha · Oicha', 'logo' => 'isp-oicha'],
            'UPM' => ['label' => 'UPM', 'description' => 'Université Pic Marguerite de Mwenda · Mwenda', 'logo' => 'upm'],
            'UCBC Beni' => ['label' => 'UCBC Beni', 'description' => 'Université Chrétienne Bilingue du Congo · Beni', 'logo' => 'ucbc-beni'],
            'UAC Beni' => ['label' => 'UAC Beni', 'description' => 'Université de l’Assomption du Congo · Beni', 'logo' => 'uac-beni'],
            'UEB Beni' => ['label' => 'UEB Beni', 'description' => 'Université Évangélique de Beni · Beni', 'logo' => 'ueb-beni'],
            'UAAC Beni' => ['label' => 'UAAC Beni', 'description' => 'Université Anglicane en Afrique Centrale · Beni', 'logo' => 'uaac-beni'],
            'UNIC Beni' => ['label' => 'UNIC Beni', 'description' => 'Université du CEPROMAD de Beni · Beni', 'logo' => 'unic-beni'],
            'ISTM Oicha' => ['label' => 'ISTM Oicha', 'description' => 'Institut Supérieur des Techniques Médicales d’Oicha · Oicha', 'logo' => 'istm-oicha'],
            'ISTAD Beni' => ['label' => 'ISTAD Beni', 'description' => 'Institut Supérieur des Techniques Appliquées et de Développement · Beni', 'logo' => 'istad-beni'],
            'ISTD Kasindi' => ['label' => 'ISTD Kasindi', 'description' => 'Institut Supérieur des Techniques de Développement de Kasindi · Kasindi', 'logo' => 'istd-kasindi'],
            'ISSTDD Mbau' => ['label' => 'ISSTDD Mbau', 'description' => 'Institut Supérieur des Sciences Techniques et du Développement Durable · Mbau', 'logo' => 'isstdd-mbau'],
            'ISTGD Kasindi' => ['label' => 'ISTGD Kasindi', 'description' => 'Institut Supérieur des Techniques de Gestion et de Développement · Kasindi', 'logo' => 'istgd-kasindi'],
            'ISP Ruw' => ['label' => 'ISP Ruw', 'description' => 'Institut Supérieur Pédagogique de Ruwenzori · Ruwenzori', 'logo' => 'isp-ruw'],
            'ISBN de Beni' => ['label' => 'ISBN de Beni', 'description' => 'Institut Supérieur du Bassin du Nil · Beni', 'logo' => 'isbn-beni'],
            'ISEAVF Cantine' => ['label' => 'ISEAVF Cantine', 'description' => 'Institut Supérieur d’Études Agronomiques Vétérinaires et Forestières · Cantine', 'logo' => 'iseavf-cantine'],
            'Unio' => ['label' => 'Unio', 'description' => 'Université d’Oicha · Oicha', 'logo' => 'unio'],
            'ISC-BULUNGU' => ['label' => 'ISC-BULUNGU', 'description' => 'Institut Supérieur de Commerce de Bulungu · Bulungu', 'logo' => 'isc-bulungu'],
            'ISC-ISIRO' => ['label' => 'ISC-ISIRO', 'description' => 'Institut Supérieur de Commerce d’Isiro · Isiro', 'logo' => 'isc-isiro'],
            'ISC-KINDU' => ['label' => 'ISC-KINDU', 'description' => 'Institut Supérieur de Commerce de Kindu · Kindu', 'logo' => 'isc-kindu'],
            'ISC-TSHIKAPA' => ['label' => 'ISC-TSHIKAPA', 'description' => 'Institut Supérieur de Commerce de Tshikapa · Tshikapa', 'logo' => 'isc-tshikapa'],
        ];
    }
}
