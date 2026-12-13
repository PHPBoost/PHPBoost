<?php
/**
 * This class offers a simple way to transform an absolute or relative link
 * to a relative one to the website root.
 * It can also deals with absolute url and will convert only those from this
 * site into relatives ones.
 * Usage :
 * <ul>
 *   <li>In content, get the url with the absolute() method. It will allow content include at multiple level</li>
 *   <li>In forms, get the url with the relative() method. It's a faster way to display url</li>
 * </ul>
 * @package     Util
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Loic ROUCHON <horn@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 12 13
 * @since       PHPBoost 2.0 - 2009 01 14
 * @author      Julien BRISWALTER <j1.seth@phpboost.com>
 * @author      Arnaud GENET <elenwii@phpboost.com>
 * @author      mipel <mipel@phpboost.com>
 * @author      janus57 <janus57@janus57.fr>
 * @author      xela <xela@phpboost.com>
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
*/

define('SERVER_URL', $_SERVER['PHP_SELF']);

class Url
{
    public const FORBID_JS_REGEX = '(?!javascript:)';
    public const PROTOCOL_REGEX = '[a-z0-9-_]+(?::[a-z0-9-_]+)*://';
    public const USER_REGEX = '[a-z0-9-_]+(?::[a-z0-9-_]+)?@';
    public const DOMAIN_REGEX = '(?:[a-z0-9-_~]+\.)*[a-z0-9-_~]+(?::[0-9]{1,5})?/';
    public const FOLDERS_REGEX = '/*(?:[A-Za-z0-9~_\.+@,-]+/+)*';
    public const FILE_REGEX = '[A-Za-z0-9-+_,~:/\.\%!=]+';
    public const ARGS_REGEX = '(/([\w/_\.#-]*(\?)?(\S+)?[^\.\s])?)?';
    public const STATUS_OK = 200;

    private static string $root = TPL_PATH_TO_ROOT;
    private static string $server = SERVER_URL;

    private string $url = '';
    private bool $is_relative = false;
    private string $path_to_root = '';
    private string $server_url = '';

    /**
     * Build a Url object.
     */
    public function __construct(string $url = '.', ?string $path_to_root = null, ?string $server_url = null)
    {
        if (!empty($url))
        {
            $this->path_to_root = $path_to_root ?? self::$root;
            $this->server_url = $server_url ?? self::$server;

            $anchor = '';
            if (($pos = TextHelper::strpos($url, '#')) !== false)
            {
                if ($pos === 0)
                {
                    $this->url = $url;
                    $this->is_relative = false;
                    return;
                }
                else
                {
                    $anchor = TextHelper::substr($url, $pos);
                    $url = TextHelper::substr($url, 0, $pos);
                }
            }

            if (preg_match('`^[a-z0-9]+\:(?!//).+`iuU', $url) > 0)
            {
                $this->url = $url;
                return;
            }
            elseif (TextHelper::strpos($url, 'www.') === 0)
            {
                $url = 'http://' . $url;
            }

            if (AppContext::get_request()->get_site_domain_name())
            {
                $url = preg_replace('`^https?://' . AppContext::get_request()->get_site_domain_name() . GeneralConfig::load()->get_site_path() . '`uUi', '', self::compress($url));
            }

            if (!TextHelper::strpos($url, '://') && TextHelper::substr($url, 0, 2) !== '//')
            {
                $this->is_relative = true;
                if (TextHelper::substr($url, 0, 1) === '/')
                {
                    $this->url = $url;
                }
                else
                {
                    $this->url = $this->root_to_local() . $url;
                }
            }
            else
            {
                $this->is_relative = false;
                $this->url = $url;
            }
            $this->url = self::compress($this->url) . $anchor;
        }
    }

    public function __unserialize(array $data): void
    {
        $this->url = $data['url'] ?? $data["\0" . self::class . "\0url"] ?? '';
        $this->is_relative = $data['is_relative'] ?? $data["\0" . self::class . "\0is_relative"] ?? false;
        $this->path_to_root = $data['path_to_root'] ?? $data["\0" . self::class . "\0path_to_root"] ?? '';
        $this->server_url = $data['server_url'] ?? $data["\0" . self::class . "\0server_url"] ?? '';
    }

    public function is_relative(): bool
    {
        return $this->is_relative;
    }

    public function relative(): string
    {
        if ($this->is_relative())
        {
            return $this->url;
        }
        else
        {
            return $this->absolute();
        }
    }

    public function rel(): string
    {
        if ($this->is_relative())
        {
            return TPL_PATH_TO_ROOT . '/' . ltrim($this->relative(), '/');
        }
        else
        {
            return $this->absolute();
        }
    }

    public function absolute(): string
    {
        if ($this->is_relative())
        {
            return self::compress($this->get_absolute_root() . $this->url);
        }
        else
        {
            return $this->url;
        }
    }

    public function root_to_local(): string
    {
        $local_path = $this->server_url;
        $local_path = TextHelper::substr(trim($local_path, '/'), TextHelper::strlen(trim(GeneralConfig::load()->get_site_path(), '/')));
        $file_begun = TextHelper::strrpos($local_path, '/');
        if ($file_begun >= 0)
        {
            $local_path = TextHelper::substr($local_path, 0, $file_begun) . '/';
        }

        return '/' . ltrim($local_path, '/');
    }

    /**
     * Prepares a string for it to be used in an URL (with only a-z, 0-9 and - characters).
     * @param string $url String to encode.
     * @return string The encoded string.
     */
    public static function encode_rewrite(?string $url): string
    {
        $url = mb_convert_encoding(TextHelper::html_entity_decode($url), 'ISO-8859-1', 'UTF-8');
        $url = TextHelper::strtolower(strtr($url, mb_convert_encoding('²ÀÁÂÃÄÅàáâãäåÒÓÔÕÖØòóôõöø°ÈÉÊËèéêëÇçÌÍÎÏìíîïÙÚÛÜùúûüÿÑñ()[]\'"~$&%*@ç!?;,:/\^¨€{}<>«»`|+.= #', 'ISO-8859-1', 'UTF-8'), '2aaaaaaaaaaaaoooooooooooooeeeeeeeecciiiiiiiiuuuuuuuuynn    --      c  ---    e         --- '));
        $url = str_replace(' ', '', $url);
        $url = str_replace('---', '-', $url);
        $url = str_replace('--', '-', $url);
        $url = trim($url, '-');

        return $url;
    }

    public static function check_url_validity(string $url): int
    {
        if (empty($url))
        {
            return false;
        }

        $status = 0;

        if (!($url instanceof Url))
        {
            $url = filter_var($url, FILTER_SANITIZE_URL);
            $url = new Url($url);
        }

        $absolute_url = $url->absolute();
        if ($absolute_url)
        {
            if (filter_var($absolute_url, FILTER_VALIDATE_URL) === false || !in_array(strtolower(parse_url($absolute_url, PHP_URL_SCHEME)), ['http', 'https'], true))
            {
                return false;
            }

            $host = parse_url($absolute_url, PHP_URL_HOST);
            if (!is_string($host) || $host === '')
            {
                return false;
            }

            $ip_addresses = self::get_public_ip_addresses(trim($host, '[]'));
            if ($ip_addresses === false)
            {
                return false;
            }

            $server_configuration = new ServerConfiguration();
            if (!$server_configuration->has_curl_extension())
            {
                return false;
            }

            $curl = curl_init($absolute_url);
            if ($curl === false)
            {
                return false;
            }

            $curl_options = [
                CURLOPT_NOBODY => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 3
            ];

            if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) === false)
            {
                $port = parse_url($absolute_url, PHP_URL_PORT) ?? (strtolower(parse_url($absolute_url, PHP_URL_SCHEME)) === 'https' ? 443 : 80);
                $curl_options[CURLOPT_RESOLVE] = array_map(
                    static fn(string $ip): string => $host . ':' . $port . ':' . (str_contains($ip, ':') ? '[' . $ip . ']' : $ip),
                    $ip_addresses
                );
            }

            if (!curl_setopt_array($curl, $curl_options))
            {
                if (\PHP_VERSION_ID < 80100)
                    curl_close($curl);
                return false;
            }

            $result = curl_exec($curl);
            if ($result !== false)
            {
                $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            }

            if (\PHP_VERSION_ID < 80100)
                curl_close($curl);
        }

        return $status === self::STATUS_OK || ($status > self::STATUS_OK && $status < 400) || $status === 429;
    }

    private static function get_public_ip_addresses(string $host): array|false
    {
        $host = trim($host, '[]');
        $ip_flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;

        if (filter_var($host, FILTER_VALIDATE_IP) !== false)
        {
            return self::is_public_ip($host, $ip_flags) ? [$host] : false;
        }

        $host = rtrim($host, '.');
        if ($host === '' || preg_match('/^(?:0x[0-9a-f]+|[0-9]+)(?:\.(?:0x[0-9a-f]+|[0-9]+))*$/iu', $host))
        {
            return false;
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (!is_array($records))
        {
            return false;
        }

        $ip_addresses = [];
        foreach ($records as $record)
        {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;
            if ($ip === null)
            {
                continue;
            }

            if (!self::is_public_ip($ip, $ip_flags))
            {
                return false;
            }
            $ip_addresses[] = $ip;
        }

        return $ip_addresses ? array_values(array_unique($ip_addresses)) : false;
    }

    private static function is_public_ip(string $ip, int $ip_flags): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, $ip_flags) === false)
        {
            return false;
        }

        $packed_ip = inet_pton($ip);
        if ($packed_ip === false)
        {
            return false;
        }

        if (strlen($packed_ip) === 4)
        {
            $non_public_ranges = [
                ['100.64.0.0', 10],
                ['192.0.0.0', 24],
                ['192.0.2.0', 24],
                ['192.88.99.0', 24],
                ['198.18.0.0', 15],
                ['198.51.100.0', 24],
                ['203.0.113.0', 24],
                ['224.0.0.0', 4]
            ];
        }
        else
        {
            if (!self::is_ip_in_range($ip, '2000::', 3))
            {
                return false;
            }

            $non_public_ranges = [
                ['2001::', 23],
                ['2001:db8::', 32],
                ['2002::', 16],
                ['3fff::', 20]
            ];
        }

        foreach ($non_public_ranges as [$network, $prefix])
        {
            if (self::is_ip_in_range($ip, $network, $prefix))
            {
                return false;
            }
        }

        return true;
    }

    private static function is_ip_in_range(string $ip, string $network, int $prefix): bool
    {
        $packed_ip = inet_pton($ip);
        $packed_network = inet_pton($network);
        if ($packed_ip === false || $packed_network === false || strlen($packed_ip) !== strlen($packed_network))
        {
            return false;
        }

        $full_bytes = intdiv($prefix, 8);
        if (substr($packed_ip, 0, $full_bytes) !== substr($packed_network, 0, $full_bytes))
        {
            return false;
        }

        $remaining_bits = $prefix % 8;
        if ($remaining_bits === 0)
        {
            return true;
        }

        $mask = (0xFF << (8 - $remaining_bits)) & 0xFF;
        return (ord($packed_ip[$full_bytes]) & $mask) === (ord($packed_network[$full_bytes]) & $mask);
    }

    public static function get_url_file_size(Url $url): int
    {
        $file_size = 0;

        if (!($url instanceof Url))
        {
            $url = new Url($url);
        }

        $file = new File($url->rel());
        if ($file->exists())
        {
            $file_size = $file->get_file_size();
        }

        if (empty($file_size) && $url->absolute())
        {
            if (function_exists('stream_context_set_default'))
            {
                stream_context_set_default(['http' => ['method' => 'HEAD', 'timeout' => 1]]);
            }

            if (function_exists('get_headers'))
            {
                $file_headers = @get_headers($url->absolute(), true);
                if (isset($file_headers[0]))
                {
                    $status = 0;
                    if (preg_match('/^HTTP\/[12]\.[01] (\d\d\d)/u', $file_headers[0], $matches))
                    {
                        $status = (int)$matches[1];
                    }

                    if ($status === self::STATUS_OK && isset($file_headers['Content-Length']))
                    {
                        $file_size = $file_headers['Content-Length'];
                    }
                }
            }
        }

        return $file_size;
    }

    public static function compress(string $url): string
    {
        $args = '';
        if (($pos = TextHelper::strpos($url, '?')) !== false)
        {
            $args = TextHelper::substr($url, $pos);
            $url = TextHelper::substr($url, 0, $pos);
        }
        $url = preg_replace(['`([^:]|^)/+`u', '`(?<!\.)\./`u'], ['$1/', ''], $url);

        do
        {
            $url = preg_replace('`/?[^/]+/\.\.`u', '', $url);
        }
        while (preg_match('`/?[^/]+/\.\.`u', $url) > 0);

        return $url . $args;
    }

    public static function get_absolute_root(): string
    {
        $config = GeneralConfig::load();
        return trim($config->get_complete_site_url(), '/');
    }

    public static function html_convert_root_relative2absolute(string $html_text, string $path_to_root = PATH_TO_ROOT, string $server_url = SERVER_URL): string
    {
        $path_to_root_bak = self::$root;
        $server_url_bak = self::$server;

        self::$root = $path_to_root;
        self::$server = $server_url;

        $result = preg_replace_callback(self::build_html_match_regex(true), [self::class, 'convert_url_to_absolute'], $html_text);

        self::$root = $path_to_root_bak;
        self::$server = $server_url_bak;

        return $result;
    }

    public static function html_convert_absolute2root_relative(string $html_text, string $path_to_root = PATH_TO_ROOT, string $server_url = SERVER_URL): string
    {
        $path_to_root_bak = self::$root;
        $server_url_bak = self::$server;

        self::$root = $path_to_root;
        self::$server = $server_url;

        $result = preg_replace_callback(self::build_html_match_regex(), [self::class, 'convert_url_to_root_relative'], $html_text);

        self::$root = $path_to_root_bak;
        self::$server = $server_url_bak;

        return $result;
    }

    public static function html_convert_root_relative2relative(string $html_text, string $path_to_root = PATH_TO_ROOT, string $server_url = SERVER_URL): string
    {
        $path_to_root_bak = self::$root;
        $server_url_bak = self::$server;

        self::$root = $path_to_root;
        self::$server = $server_url;

        $result = preg_replace_callback(self::build_html_match_regex(true), [self::class, 'convert_url_to_relative'], $html_text);

        self::$root = $path_to_root_bak;
        self::$server = $server_url_bak;

        return $result;
    }

    public static function get_relative(string $url, ?string $path_to_root = null, ?string $server_url = null): string
    {
        $o_url = new Url($url, $path_to_root, $server_url);
        return $o_url->relative();
    }

    public static function get_wellformness_regex(int $protocol = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $user = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $domain = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $folders = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $file = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $args = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, bool $forbid_js = true): string
    {
        $protocol_regex_secured = $forbid_js ? self::FORBID_JS_REGEX . self::PROTOCOL_REGEX : self::PROTOCOL_REGEX;

        $regex = RegexHelper::set_subregex_multiplicity($protocol_regex_secured, $protocol)
            . RegexHelper::set_subregex_multiplicity(self::USER_REGEX, $user)
            . RegexHelper::set_subregex_multiplicity(self::DOMAIN_REGEX, $domain)
            . RegexHelper::set_subregex_multiplicity(self::FOLDERS_REGEX, $folders)
            . RegexHelper::set_subregex_multiplicity(self::FILE_REGEX, $file)
            . RegexHelper::set_subregex_multiplicity(self::ARGS_REGEX, $args);

        return $regex;
    }

    public static function check_wellformness(string $url, int $protocol = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $user = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $domain = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $folders = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $file = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, int $args = RegexHelper::REGEX_MULTIPLICITY_OPTIONNAL, bool $forbid_js = true): bool
    {
        return (bool)preg_match('`^' . self::get_wellformness_regex($protocol, $user, $domain, $folders, $file, $args, $forbid_js) . '$`iu', $url);
    }

    private static function convert_url_to_absolute(array $url_params): string
    {
        $url = new Url($url_params[2]);
        $url_params[2] = $url->absolute();
        return $url_params[1] . $url_params[2] . $url_params[3];
    }

    private static function convert_url_to_root_relative(array $url_params): string
    {
        $url = new Url($url_params[2]);
        $url_params[2] = $url->relative();
        return $url_params[1] . $url_params[2] . $url_params[3];
    }

    private static function convert_url_to_relative(array $url_params): string
    {
        $url = new Url($url_params[2]);
        if ($url->is_relative())
        {
            $url_params[2] = self::compress(self::$root . $url->relative());
        }
        return $url_params[1] . $url_params[2] . $url_params[3];
    }

    private static function build_html_match_regex(bool $only_match_relative = false): array
    {
        static $regex_match_all = null;
        static $regex_only_match_relative = null;

        if ((!$only_match_relative && $regex_match_all === null) || ($only_match_relative && $regex_only_match_relative === null))
        {
            $regex = [];
            $nodes = ['a', 'img', 'form', 'object', 'param name="movie"'];
            $attributes = ['href', 'src', 'action', 'data', 'value'];

            foreach ($nodes as $i => $node)
            {
                $a_regex = '`(<' . $node . ' [^>]*(?<= )' . $attributes[$i] . '=")(';
                if ($only_match_relative)
                {
                    $a_regex .= '/';
                }
                $a_regex .= '[^"]+)(")`isuU';
                $regex[] = $a_regex;
            }

            $regex[] = '`(<script><!--\s*insert(?:Sound|Movie)Player\\(")(' . ($only_match_relative ? '/' : '') . '[^"]+)("\\)\s*--></script>)`isuU';

            if ($only_match_relative)
            {
                $regex_only_match_relative = $regex;
            }
            else
            {
                $regex_match_all = $regex;
            }
        }

        return $only_match_relative ? $regex_only_match_relative : $regex_match_all;
    }

    public static function to_rel(mixed $url): string
    {
        if (!($url instanceof Url))
        {
            $url = new Url($url);
        }
        return $url->rel();
    }

    public static function to_relative(mixed $url): string
    {
        if (!($url instanceof Url))
        {
            $url = new Url($url);
        }
        return $url->relative();
    }

    public static function to_absolute(mixed $url): string
    {
        if (!($url instanceof Url))
        {
            $url = new Url($url);
        }
        return $url->absolute();
    }

    public static function is_current_url(string $check_url, bool $real_url = false): bool
    {
        $general_config = GeneralConfig::load();
        $site_path = $general_config->get_default_site_path();
        $current_url = str_replace($site_path, '', REWRITED_SCRIPT);
        $other_home_page = trim($general_config->get_other_home_page(), '/');
        $path = trim($current_url, '/');

        if (!empty($path) || (!empty($other_home_page) && $path === $other_home_page))
        {
            $module_name = explode('/', $path);
            $running_module_name = $module_name[0];
        }
        else
        {
            $module_home_page = $general_config->get_module_home_page();
            $running_module_name = empty($other_home_page) && !empty($module_home_page) ? $module_home_page : '';
        }

        $current_url = ($current_url === '/' && $running_module_name) ? '/' . $running_module_name . '/' : $current_url;

        if ($real_url)
        {
            return $current_url === $check_url;
        }
        return TextHelper::strpos($current_url, $check_url) !== false;
    }
}
?>
