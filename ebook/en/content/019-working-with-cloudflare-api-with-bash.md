# Using the Cloudflare API with Bash

Cloudflare sits in front of many websites as a CDN and protects them against DDoS attacks. When your site is under attack, you can turn on "I'm Under Attack" mode, which shows visitors a short check page before they reach your server. In this chapter you will write a script that turns this mode on and off through the Cloudflare API, using `curl` and `jq` from the previous chapter.

## What you need

* A Cloudflare account with your domain (a "zone" in Cloudflare terms) added to it.
* `curl` and `jq` installed.
* An API token, which you create in the next step.

The full API reference is at [developers.cloudflare.com/api](https://developers.cloudflare.com/api/).

## Create an API token

Older guides use your Global API Key with the `X-Auth-Email` and `X-Auth-Key` headers. Do not do that: the Global API Key can do everything on your account. Create an API token instead, and give it only the permissions the script needs.

In the Cloudflare dashboard, open your profile, go to **API Tokens** and select **Create Token**. Start from scratch with a custom token instead of a template, and set:

* **Permissions:** `Zone` / `Zone Settings` / `Edit`. Add `Zone` / `Zone` / `Read` if you also want to look up the zone ID with the API.
* **Zone Resources:** `Include` / `Specific zone` / your domain.

Cloudflare shows the token only once, so copy it then. The [Create API token](https://developers.cloudflare.com/fundamentals/api/get-started/create-token/) page in the Cloudflare docs has the details.

## Keep the token out of your scripts

Never write the token in a script. Scripts end up in Git repositories, backups and screenshots. Keep it in an environment variable instead. `read -s` reads it without showing it on the screen and without saving it in your shell history:

```bash
read -rsp "Cloudflare API token: " CF_API_TOKEN && echo
export CF_API_TOKEN
```

For a script that runs from cron, put the variables in a file that only you can read, for example `~/.config/cloudflare.env`:

```ini
CF_API_TOKEN=your-token-here
CF_ZONE_ID=your-zone-id-here
```

```bash
chmod 600 ~/.config/cloudflare.env
```

Then load it before you run the script:

```bash
set -a
# shellcheck source=/dev/null
source ~/.config/cloudflare.env
set +a
```

`set -a` exports every variable that is set until `set +a`, so the script can see them. The `# shellcheck` comment tells ShellCheck not to look for a file it cannot see.

## Check the token

Every request sends the token in an `Authorization: Bearer` header. This endpoint checks that a token works:

```bash
curl -sS https://api.cloudflare.com/client/v4/user/tokens/verify \
    -H "Authorization: Bearer ${CF_API_TOKEN}" | jq .
```

```text
{
  "result": {
    "id": "100bf38cc8393103870917dd535e0628",
    "status": "active"
  },
  "success": true,
  "errors": [],
  "messages": [
    {
      "code": 10000,
      "message": "This API Token is valid and active",
      "type": null
    }
  ]
}
```

Every Cloudflare API response has the same shape: `success` is `true` or `false`, `errors` lists what went wrong, and `result` holds the data.

## Find the zone ID

API calls for a domain use its zone ID. You can copy it from the **Overview** page of the domain in the dashboard, or ask the API (this needs the `Zone` / `Read` permission):

```bash
curl -sS "https://api.cloudflare.com/client/v4/zones?name=example.com" \
    -H "Authorization: Bearer ${CF_API_TOKEN}" | jq -r '.result[] | "\(.id)  \(.name)"'
```

```text
023e105f4ecef8ad9ca31a8372d0c353  example.com
```

Save it in a variable as well:

```bash
export CF_ZONE_ID="023e105f4ecef8ad9ca31a8372d0c353"
```

## The security level setting

"I'm Under Attack" mode is the `security_level` zone setting with the value `under_attack`. You read it with a `GET` request and change it with a `PATCH` request to the same URL:

```text
GET   https://api.cloudflare.com/client/v4/zones/{zone_id}/settings/security_level
PATCH https://api.cloudflare.com/client/v4/zones/{zone_id}/settings/security_level
```

The `PATCH` request takes a JSON body such as `{"value": "under_attack"}`. To turn the mode off, set the value back to a normal level such as `medium`. See [Edit zone setting](https://developers.cloudflare.com/api/resources/zones/subresources/settings/methods/edit/) in the API reference and [Security Level](https://developers.cloudflare.com/waf/tools/security-level/) for what the setting does.

## The script

Save this as `under-attack.sh`:

```bash
#!/bin/bash
# Turn Cloudflare "I'm Under Attack" mode on or off, or show the current setting.
# Usage: ./under-attack.sh on|off|status
# Needs CF_API_TOKEN and CF_ZONE_ID in the environment.

normal_level="medium"

if [[ -z "${CF_API_TOKEN:-}" || -z "${CF_ZONE_ID:-}" ]]; then
    echo "Error: set CF_API_TOKEN and CF_ZONE_ID first." >&2
    exit 1
fi

url="https://api.cloudflare.com/client/v4/zones/${CF_ZONE_ID}/settings/security_level"

case "${1:-}" in
    on)     level="under_attack" ;;
    off)    level="$normal_level" ;;
    status) level="" ;;
    *)
        echo "Usage: $0 on|off|status" >&2
        exit 1
        ;;
esac

if [[ -n "$level" ]]; then
    response=$(curl -sS -X PATCH "$url" \
        -H "Authorization: Bearer ${CF_API_TOKEN}" \
        -H "Content-Type: application/json" \
        --data "$(jq -n --arg value "$level" '{value: $value}')")
else
    response=$(curl -sS "$url" -H "Authorization: Bearer ${CF_API_TOKEN}")
fi

# Every Cloudflare API response has "success" and an "errors" list.
if [[ "$(jq -r '.success' <<< "$response")" != "true" ]]; then
    echo "The Cloudflare API request failed:" >&2
    jq -r '.errors[]? | "  \(.code): \(.message)"' <<< "$response" >&2
    exit 1
fi

jq -r '"Security level: \(.result.value) (last changed \(.result.modified_on))"' <<< "$response"
```

How it works:

* The `case` statement turns the argument into the value to send. `status` sends nothing and only reads the setting.
* `jq -n --arg` builds the JSON body, so the quoting is always correct.
* The script checks `success` in the response instead of the HTTP status code, and prints the error messages from Cloudflare if the request failed. `curl -sS` hides the progress bar but still prints network errors.
* The token comes from the environment and never appears in the script.

Make it executable and try it:

```bash
chmod +x under-attack.sh
./under-attack.sh status
./under-attack.sh on
./under-attack.sh off
```

The output looks like this:

```text
Security level: medium (last changed 2026-11-20T09:15:42.123456Z)
Security level: under_attack (last changed 2026-12-07T12:20:34.710213Z)
Security level: medium (last changed 2026-12-07T12:21:38.765108Z)
```

If the token is wrong or does not have the right permission, Cloudflare says so and the script exits with code 1:

```text
The Cloudflare API request failed:
  10000: Authentication error
```

>{notice} "I'm Under Attack" mode also challenges requests to your own API endpoints and webhooks. Turn it on only while you need it, or exclude those paths with a Cloudflare configuration rule.

## Going further

As an exercise, run the script from a monitoring check or a cron job: read the load average from `/proc/loadavg`, compare it with the number of CPUs from `nproc`, and call `./under-attack.sh on` when the load stays high. Keep in mind that a server under heavy attack may be too busy to run the check, so an external monitoring system is a more reliable trigger.

You now know how to call a real REST API from Bash with a token, `curl` and `jq`. The next chapter turns to the logs on your own server.
