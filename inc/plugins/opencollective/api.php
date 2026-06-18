<?php

if (!defined("IN_MYBB")) {
    die("Direct initialization of this file is not allowed.");
}

function opencollective_api_query($query, $variables = array())
{
    global $mybb;

    $json = json_encode(array(
        "query"     => $query,
        "variables" => $variables,
    ));

    $headers = array(
        "Content-Type: application/json",
        "User-Agent: MyBB-OpenCollective/" . OC_PLUGIN_VERSION,
    );

    $token = $mybb->settings["oc_personal_token"] ?? "";
    if (!empty($token)) {
        $headers[] = "Personal-Token: " . $token;
    }

    $ch = curl_init();
    if ($ch === false) {
        return opencollective_api_fallback($query, $variables, $headers);
    }

    $curl_opts = array(
        CURLOPT_URL            => OC_API_ENDPOINT,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $json,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
    );

    if (file_exists(MYBB_ROOT . "inc/cacert.pem")) {
        $curl_opts[CURLOPT_CAINFO] = MYBB_ROOT . "inc/cacert.pem";
    }

    curl_setopt_array($ch, $curl_opts);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false || $http_code !== 200) {
        return null;
    }

    $data = json_decode($response, true);
    if (isset($data["errors"])) {
        return null;
    }

    return $data["data"] ?? null;
}

function opencollective_api_fallback($query, $variables, $headers)
{
    $json = json_encode(array(
        "query"     => $query,
        "variables" => $variables,
    ));

    $header_string = "";
    foreach ($headers as $h) {
        $header_string .= $h . "\r\n";
    }

    $opts = array(
        "http" => array(
            "method"  => "POST",
            "header"  => $header_string,
            "content" => $json,
            "timeout" => 10,
        ),
        "ssl" => array(
            "verify_peer" => true,
        ),
    );

    $context = stream_context_create($opts);
    $response = @file_get_contents(OC_API_ENDPOINT, false, $context);

    if ($response === false) {
        return null;
    }

    $data = json_decode($response, true);
    if (isset($data["errors"])) {
        return null;
    }

    return $data["data"] ?? null;
}

function opencollective_fetch_collective($slug)
{
    if (empty($slug)) {
        return null;
    }

    $query = '
    query Collective($slug: String!) {
        collective(slug: $slug) {
            name
            slug
            description
            currency
            imageUrl
            stats {
                totalAmountReceived {
                    value
                    currency
                }
                yearlyBudget {
                    value
                    currency
                }
                contributors {
                    all
                    organizations
                    individuals
                }
            }
        }
    }';

    $result = opencollective_api_query($query, array("slug" => $slug));
    if (!$result || !isset($result["collective"])) {
        return null;
    }

    return $result["collective"];
}

function opencollective_fetch_backers($slug, $include_email = false)
{
    if (empty($slug)) {
        return null;
    }

    $email_fragment = '';
    if ($include_email) {
        $email_fragment = '... on Individual { email }';
    }

    $query = '
    query Collective($slug: String!) {
        collective(slug: $slug) {
            members(role: BACKER, limit: 500) {
                totalCount
                nodes {
                    id
                    role
                    account {
                        id
                        name
                        slug
                        imageUrl
                        website
                        ' . $email_fragment . '
                    }
                    tier {
                        name
                        amountType
                        minimumAmount {
                            value
                            currency
                        }
                    }
                }
            }
        }
    }';

    $result = opencollective_api_query($query, array("slug" => $slug));
    if (!$result || !isset($result["collective"]["members"]["nodes"])) {
        return null;
    }

    $backers = array();
    foreach ($result["collective"]["members"]["nodes"] as $node) {
        $account = $node["account"];
        $website = $account["website"] ?? "";
        $slug = $account["slug"] ?? "";
        if (!empty($website)) {
            $url = $website;
        } elseif (!empty($slug)) {
            $url = "https://opencollective.com/" . $slug;
        } else {
            $url = "#";
        }

        $backer = array(
            "id"       => $account["id"] ?? "",
            "name"     => $account["name"] ?? "Anonymous",
            "slug"     => $slug,
            "imageUrl" => $account["imageUrl"] ?? "",
            "url"      => $url,
        );

        if ($include_email && isset($account["email"])) {
            $backer["email"] = $account["email"];
        }

        if (isset($node["tier"]["minimumAmount"]["value"])) {
            $amount = $node["tier"]["minimumAmount"]["value"];
            $currency = $node["tier"]["minimumAmount"]["currency"] ?? "USD";
            $backer["contribution"] = $amount . " " . $currency;
        }

        $backers[] = $backer;
    }

    return $backers;
}

function opencollective_fetch_tiers($slug)
{
    if (empty($slug)) {
        return null;
    }

    $query = '
    query Collective($slug: String!) {
        collective(slug: $slug) {
            tiers {
                totalCount
                nodes {
                    id
                    name
                    slug
                    description
                    amountType
                    minimumAmount {
                        value
                        currency
                    }
                    stats {
                        totalContributors
                        totalAmountReceived {
                            value
                            currency
                        }
                    }
                }
            }
        }
    }';

    $result = opencollective_api_query($query, array("slug" => $slug));
    if (!$result || !isset($result["collective"]["tiers"]["nodes"])) {
        return null;
    }

    return $result["collective"]["tiers"]["nodes"];
}
