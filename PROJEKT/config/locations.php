<?php

function gjej_normalize_place($text) {
    $text = mb_strtolower(trim((string) $text), "UTF-8");
    $map = [
        "ë" => "e", "ç" => "c", "ä" => "a", "ö" => "o", "ü" => "u",
        "š" => "s", "ž" => "z", "ć" => "c", "đ" => "d", "č" => "c"
    ];
    $text = strtr($text, $map);
    $text = preg_replace("/[^a-z0-9\s]/u", " ", $text);
    return trim(preg_replace("/\s+/", " ", $text));
}

function gjej_kosovo_places() {
    return [
        ["names" => ["ulpiana"], "label" => "Ulpiana, Prishtinë", "city" => "Prishtinë", "lat" => 42.6495, "lng" => 21.1665, "precise" => true],
        ["names" => ["dardania"], "label" => "Dardania, Prishtinë", "city" => "Prishtinë", "lat" => 42.6538, "lng" => 21.1570, "precise" => true],
        ["names" => ["bregu i diellit", "sunny hill"], "label" => "Bregu i Diellit, Prishtinë", "city" => "Prishtinë", "lat" => 42.6550, "lng" => 21.1800, "precise" => true],
        ["names" => ["kalabria"], "label" => "Kalabria, Prishtinë", "city" => "Prishtinë", "lat" => 42.6400, "lng" => 21.1450, "precise" => true],
        ["names" => ["mati 1", "mati"], "label" => "Mati, Prishtinë", "city" => "Prishtinë", "lat" => 42.6750, "lng" => 21.1580, "precise" => true],
        ["names" => ["taslixhe", "taslixhe"], "label" => "Taslixhe, Prishtinë", "city" => "Prishtinë", "lat" => 42.6700, "lng" => 21.1450, "precise" => true],
        ["names" => ["lakrishte"], "label" => "Lakrishtë, Prishtinë", "city" => "Prishtinë", "lat" => 42.6450, "lng" => 21.1750, "precise" => true],
        ["names" => ["arbria", "dragodan"], "label" => "Arbëria, Prishtinë", "city" => "Prishtinë", "lat" => 42.6680, "lng" => 21.1550, "precise" => true],
        ["names" => ["kodra e trimave"], "label" => "Kodra e Trimave, Prishtinë", "city" => "Prishtinë", "lat" => 42.6800, "lng" => 21.1750, "precise" => true],
        ["names" => ["qendra e prishtines", "qendra"], "label" => "Qendra, Prishtinë", "city" => "Prishtinë", "lat" => 42.6629, "lng" => 21.1655, "precise" => true],
        ["names" => ["prishtine", "prishtina", "pristina"], "label" => "Prishtinë", "city" => "Prishtinë", "lat" => 42.6629, "lng" => 21.1655],
        ["names" => ["gjilan", "gnjilane"], "label" => "Gjilan", "city" => "Gjilan", "lat" => 42.4635, "lng" => 21.4694],
        ["names" => ["prizren"], "label" => "Prizren", "city" => "Prizren", "lat" => 42.2139, "lng" => 20.7397],
        ["names" => ["peje", "pec"], "label" => "Pejë", "city" => "Pejë", "lat" => 42.6593, "lng" => 20.2883],
        ["names" => ["mitrovice", "mitrovica"], "label" => "Mitrovicë", "city" => "Mitrovicë", "lat" => 42.8914, "lng" => 20.8660],
        ["names" => ["ferizaj", "urosevac"], "label" => "Ferizaj", "city" => "Ferizaj", "lat" => 42.3706, "lng" => 21.1553],
        ["names" => ["gjakove", "djakovica"], "label" => "Gjakovë", "city" => "Gjakovë", "lat" => 42.3803, "lng" => 20.4308],
        ["names" => ["vushtrri", "vucitrn"], "label" => "Vushtrri", "city" => "Vushtrri", "lat" => 42.8231, "lng" => 20.9675],
        ["names" => ["podujeve", "podujeva"], "label" => "Podujevë", "city" => "Podujevë", "lat" => 42.9106, "lng" => 21.1933],
        ["names" => ["suhareke", "suva reka"], "label" => "Suharekë", "city" => "Suharekë", "lat" => 42.3586, "lng" => 20.8250],
        ["names" => ["rahovec", "orahovac"], "label" => "Rahovec", "city" => "Rahovec", "lat" => 42.3997, "lng" => 20.6547],
        ["names" => ["malisheve"], "label" => "Malishevë", "city" => "Malishevë", "lat" => 42.4822, "lng" => 20.7458],
        ["names" => ["lipjan", "lipljan"], "label" => "Lipjan", "city" => "Lipjan", "lat" => 42.5217, "lng" => 21.1258],
        ["names" => ["drenas", "gllogoc", "glogovac"], "label" => "Drenas", "city" => "Drenas", "lat" => 42.6219, "lng" => 20.8933],
        ["names" => ["istog", "istok"], "label" => "Istog", "city" => "Istog", "lat" => 42.7806, "lng" => 20.4875],
        ["names" => ["kline", "klina"], "label" => "Klinë", "city" => "Klinë", "lat" => 42.6217, "lng" => 20.5778],
        ["names" => ["skenderaj", "srbica"], "label" => "Skenderaj", "city" => "Skenderaj", "lat" => 42.7467, "lng" => 20.7886],
        ["names" => ["viti", "vitina"], "label" => "Viti", "city" => "Viti", "lat" => 42.3214, "lng" => 21.3583],
        ["names" => ["kamenice", "kamenica"], "label" => "Kamenicë", "city" => "Kamenicë", "lat" => 42.5875, "lng" => 21.5750],
        ["names" => ["kacanik"], "label" => "Kaçanik", "city" => "Kaçanik", "lat" => 42.2308, "lng" => 21.2597],
        ["names" => ["shtime"], "label" => "Shtime", "city" => "Shtime", "lat" => 42.4331, "lng" => 21.0397],
        ["names" => ["obiliq", "kastriot"], "label" => "Obiliq", "city" => "Obiliq", "lat" => 42.6869, "lng" => 21.0778],
        ["names" => ["fushe kosove"], "label" => "Fushë Kosovë", "city" => "Fushë Kosovë", "lat" => 42.6361, "lng" => 21.0961],
        ["names" => ["gracanice", "gracanica"], "label" => "Graçanicë", "city" => "Graçanicë", "lat" => 42.6014, "lng" => 21.1958],
        ["names" => ["hani i elezit"], "label" => "Hani i Elezit", "city" => "Hani i Elezit", "lat" => 42.1472, "lng" => 21.2992],
        ["names" => ["shtime"], "label" => "Shtime", "city" => "Shtime", "lat" => 42.4331, "lng" => 21.0397],
    ];
}

function gjej_geocode_location($text, $id = 0) {
    $raw = trim((string) $text);
    if ($raw === "" || preg_match("/^kosov/i", $raw)) {
        return [null, null];
    }

    $norm = gjej_normalize_place($raw);
    $best = null;
    $bestLen = 0;

    foreach (gjej_kosovo_places() as $place) {
        foreach ($place["names"] as $name) {
            $name = gjej_normalize_place($name);
            if ($name === "") {
                continue;
            }
            if (preg_match("/\b" . preg_quote($name, "/") . "\b/", $norm) || strpos($norm, $name) !== false) {
                $len = strlen($name);
                if ($len > $bestLen) {
                    $best = $place;
                    $bestLen = $len;
                }
            }
        }
    }

    if (!$best) {
        return [null, null];
    }

    $lat = (float) $best["lat"];
    $lng = (float) $best["lng"];

    if (empty($best["precise"]) && (int) $id > 0) {
        $lat += (((int) $id % 17) - 8) * 0.0032;
        $lng += (((int) $id % 13) - 6) * 0.0038;
    }

    return [round($lat, 7), round($lng, 7)];
}

function gjej_nearest_city_label($lat, $lng) {
    $best = null;
    $bestDist = PHP_FLOAT_MAX;
    foreach (gjej_kosovo_places() as $place) {
        if (!empty($place["precise"])) {
            continue;
        }
        $dLat = deg2rad($place["lat"] - $lat);
        $dLng = deg2rad($place["lng"] - $lng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad($place["lat"])) * sin($dLng / 2) ** 2;
        $km = 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
        if ($km < $bestDist) {
            $bestDist = $km;
            $best = $place["city"];
        }
    }
    return $best ?: "Kosovë";
}
