<?php

namespace App\Services\Spider;

use App\Models\Player;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\FileService;

/**
 * 中羽在线爬虫服务
 * 用于抓取中羽在线网站的球员信息和比赛数据
 */
class BbsSpiderService
{
    /**
     * 中羽在线网站基础URL
     */
    private string $baseUrl = 'https://www.badmintoncn.com';

    /**
     * 球员信息页面URL模板
     */
    private string $playerUrlTemplate = 'https://www.badmintoncn.com/cbo_star/star_view.php?sid=';

    /**
     * Cookie存储文件路径
     */
    private string $cookieFile;

    /**
     * 文件服务
     * 
     * @var FileService
     */
    private FileService $fileService;

    /**
     * User-Agent 列表（用于随机选择）
     */
    private array $userAgents = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:121.0) Gecko/20100101 Firefox/121.0',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15',
    ];

    /**
     * 构造函数
     */
    public function __construct(FileService $fileService)
    {
        $this->cookieFile = storage_path('app/spider_cookies.txt');
        $this->fileService = $fileService;
    }
    
    /**
     * 获取随机User-Agent
     */
    private function getRandomUserAgent(): string
    {
        return $this->userAgents[array_rand($this->userAgents)];
    }

    /**
     * 设置自定义Cookie字符串
     * 
     * @param string $cookieString Cookie字符串，格式如：name1=value1; name2=value2
     * @return void
     */
    public function setCookieString(string $cookieString): void
    {
        // 将Cookie字符串写入文件
        file_put_contents($this->cookieFile, $cookieString);
    }

    /**
     * 访问首页获取Cookie
     * 
     * @return bool
     */
    private function visitHomePage(): bool
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->baseUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_HTTPHEADER => [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language: zh-CN,zh;q=0.9,en;q=0.8',
            ],
        ]);
        
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        sleep(1); // 等待1秒
        
        return $httpCode === 200;
    }

    /**
     * 测试URL是否可访问
     * 
     * @param string $url
     * @return array
     */
    public function testUrl(string $url): array
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_NOBODY => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_VERBOSE => true,
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $info = curl_getinfo($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        return [
            'url' => $url,
            'http_code' => $httpCode,
            'error' => $error,
            'info' => $info,
            'response_preview' => mb_substr($response, 0, 1000)
        ];
    }

    /**
     * 抓取单个球员信息
     * 
     * @param int $sid 球员ID
     * @param bool $saveToDb 是否保存到数据库
     * @return array
     */
    public function fetchPlayer(int $sid, bool $saveToDb = false): array
    {
        try {
            $url = $this->playerUrlTemplate . $sid;
            
            Log::info('开始抓取球员信息', ['sid' => $sid, 'url' => $url]);
            
            // 读取保存的Cookie
            $cookieString = '';
            if (file_exists($this->cookieFile)) {
                $cookieString = trim(file_get_contents($this->cookieFile));
            }
            
            // 使用 file_get_contents 带Cookie和随机User-Agent
            $userAgent = $this->getRandomUserAgent();
            $headers = "User-Agent: {$userAgent}\r\n" .
                       "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8\r\n" .
                       "Accept-Language: zh-CN,zh;q=0.9\r\n" .
                       "Referer: https://www.badmintoncn.com/cbo_star/\r\n";
            
            if (!empty($cookieString)) {
                $headers .= "Cookie: {$cookieString}\r\n";
                Log::info('使用Cookie访问', ['cookie_preview' => mb_substr($cookieString, 0, 100)]);
            }
            
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => $headers,
                    'timeout' => 30,
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ]
            ]);
            
            $html = @file_get_contents($url, false, $context);
            
            if ($html === false) {
                // file_get_contents 失败，尝试用 cURL
                Log::info('file_get_contents 失败，尝试使用 cURL');
                
                $ch = curl_init();
                $userAgent = $this->getRandomUserAgent();
                curl_setopt_array($ch, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_HTTPHEADER => [
                        "User-Agent: {$userAgent}",
                        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                        'Accept-Language: zh-CN,zh;q=0.9',
                        'Referer: https://www.badmintoncn.com/cbo_star/',
                    ],
                ]);
                
                $html = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                curl_close($ch);
                
                if ($error) {
                    throw new \Exception('cURL错误: ' . $error);
                }
                
                if ($httpCode !== 200 || empty($html)) {
                    Log::error('请求失败', [
                        'sid' => $sid,
                        'url' => $url,
                        'http_code' => $httpCode,
                        'response_preview' => mb_substr($html, 0, 500)
                    ]);
                    throw new \Exception("HTTP请求失败，状态码: {$httpCode}");
                }
            }
            
            if (empty($html)) {
                throw new \Exception('获取到的页面内容为空');
            }
            
            // 解析HTML获取球员信息
            $playerData = $this->parsePlayerHtml($html, $sid);
            
            // 标准化数据
            $playerData = $this->normalizePlayerData($playerData);
            
            // 下载头像 (新增)
            if (!empty($playerData['avatar_url']) && $saveToDb) {
                try {
                    // 只有保存到数据库时才下载图片，避免测试时下载垃圾文件
                    $localPath = $this->fileService->downloadImage(
                        $playerData['avatar_url'], 
                        'uploads/players', 
                        (string)$sid
                    );
                    
                    if ($localPath) {
                        $playerData['avatar_url'] = $localPath;
                        Log::info('头像已下载到本地', ['sid' => $sid, 'path' => $localPath]);
                    }
                } catch (\Exception $e) {
                    Log::warning('头像下载失败', ['sid' => $sid, 'url' => $playerData['avatar_url'], 'error' => $e->getMessage()]);
                }
            }
            
            // 保存到数据库
            $player = null;
            if ($saveToDb) {
                $player = $this->savePlayerToDb($playerData);
                Log::info('球员信息已保存到数据库', ['sid' => $sid, 'player_id' => $player->id]);
            }
            
            Log::info('球员信息抓取成功', ['sid' => $sid, 'data' => $playerData]);
            
            return [
                'success' => true,
                'message' => '抓取成功',
                'data' => $playerData,
                'player' => $player
            ];
            
        } catch (\Exception $e) {
            Log::error('抓取球员信息失败', [
                'sid' => $sid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => '抓取失败: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * 批量抓取球员信息
     * 
     * @param int $startSid 起始球员ID
     * @param int $endSid 结束球员ID
     * @param bool $saveToDb 是否保存到数据库
     * @return array
     */
    public function fetchPlayers(int $startSid, int $endSid, bool $saveToDb = false): array
    {
        $results = [];
        $successCount = 0;
        $failCount = 0;
        
        Log::info('开始批量抓取球员信息', [
            'startSid' => $startSid,
            'endSid' => $endSid,
            'total' => $endSid - $startSid + 1
        ]);
        
        for ($sid = $startSid; $sid <= $endSid; $sid++) {
            $result = $this->fetchPlayer($sid, $saveToDb);
            
            if ($result['success']) {
                $successCount++;
            } else {
                $failCount++;
            }
            
            $results[] = [
                'sid' => $sid,
                'success' => $result['success'],
                'data' => $result['data']
            ];
            
            // 避免请求过快，固定休眠1秒
            sleep(1);
        }
        
        Log::info('批量抓取完成', [
            'total' => count($results),
            'success' => $successCount,
            'fail' => $failCount
        ]);
        
        return [
            'success' => true,
            'message' => "抓取完成，成功: {$successCount}, 失败: {$failCount}",
            'data' => [
                'total' => count($results),
                'success_count' => $successCount,
                'fail_count' => $failCount,
                'players' => $results
            ]
        ];
    }

    /**
     * 解析球员HTML页面，提取球员信息
     * 
     * @param string $html HTML内容
     * @param int $sid 球员ID
     * @return array
     */
    private function parsePlayerHtml(string $html, int $sid): array
    {
        // 转换编码：GBK -> UTF-8
        $html = mb_convert_encoding($html, 'UTF-8', 'GBK');
        
        $playerData = [
            'sid' => $sid,
            'bwf_id' => null,
            'name_cn' => null,
            'name_en' => null,
            'gender' => null,
            'date_of_birth' => null,
            'country_code' => null,
            'handedness' => null,
            'height_cm' => null,
            'playing_style' => null,
            'avatar_url' => null,
        ];
        
        // 1. 提取标题中的中英文姓名
        if (preg_match('/<title>(.*?)\s+(.*?)\s+-\s+中羽在线<\/title>/is', $html, $matches)) {
            $playerData['name_cn'] = trim($matches[1]);
            $playerData['name_en'] = trim($matches[2]);
        }
        
        // 2. 提取头像URL
        // 匹配格式：<img src="/cbo_star/upstar/1.jpg" 或 <img src="/cbo_star/upstar/1_1234567890.jpg"
        if (preg_match('/<img\s+src="(\/cbo_star\/upstar\/' . $sid . '(?:_\d+)?\.jpg)"/i', $html, $matches)) {
            $playerData['avatar_url'] = 'https://www.badmintoncn.com' . $matches[1];
        } elseif (preg_match('/<img\s+(?:data-)?src="([^"]*\/cbo_star\/upstar\/' . $sid . '[^"]*\.jpg)"/i', $html, $matches)) {
            $avatarUrl = $matches[1];
            if (!str_starts_with($avatarUrl, 'http')) {
                $avatarUrl = 'https://www.badmintoncn.com' . $avatarUrl;
            }
            $playerData['avatar_url'] = $avatarUrl;
        } else {
            // 如果没有找到头像，尝试默认路径
            $playerData['avatar_url'] = 'https://www.badmintoncn.com/cbo_star/upstar/' . $sid . '.jpg';
        }
        
        // 3. 提取国家/地区
        if (preg_match('/<img src="images\/bwflag\/([a-z]+)\.png"[^>]*>\s*([^<\r\n]+)/is', $html, $matches)) {
            $countryCode = trim($matches[1]);
            $countryName = trim($matches[2]);
            $playerData['country_code'] = strtoupper($countryCode);
            
            // 特殊处理中国
            if ($countryName === '中国' || $countryCode === 'china') {
                $playerData['country_code'] = 'CHN';
            }
        }
        
        // 4. 提取性别（从项目类型判断）
        // 尝试多种匹配方式
        if (preg_match('/项目：(男|女)子(单打|双打|混合双打)/u', $html, $matches)) {
            $playerData['gender'] = $matches[1] === '男' ? 'M' : 'F';
            $playerData['playing_style'] = $matches[1] . '子' . $matches[2];
        } elseif (preg_match('/项目[：:]\s*(男|女)/u', $html, $matches)) {
            // 尝试更宽松的匹配
            $playerData['gender'] = $matches[1] === '男' ? 'M' : 'F';
        } elseif (preg_match('/(男|女)子单打/u', $html, $matches)) {
            // 只匹配男子/女子单打
            $playerData['gender'] = $matches[1] === '男' ? 'M' : 'F';
            $playerData['playing_style'] = $matches[0];
        } elseif (preg_match('/(男|女)子双打/u', $html, $matches)) {
            // 只匹配男子/女子双打
            $playerData['gender'] = $matches[1] === '男' ? 'M' : 'F';
            $playerData['playing_style'] = $matches[0];
        } elseif (preg_match('/混合双打/u', $html)) {
            // 混双的情况，尝试从名字推断
            $playerData['playing_style'] = '混合双打';
            // 暂时不设置性别，后面会有默认处理
        }
        
        // 5. 提取身高
        if (preg_match('/身高：(\d+)cm/u', $html, $matches)) {
            $playerData['height_cm'] = (int)$matches[1];
        }
        
        // 6. 提取生日
        if (preg_match('/生日：(\d{4})年(\d{1,2})月(\d{1,2})日/u', $html, $matches)) {
            $year = $matches[1];
            $month = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
            $day = str_pad($matches[3], 2, '0', STR_PAD_LEFT);
            $playerData['date_of_birth'] = "{$year}-{$month}-{$day}";
        }
        
        // 7. 提取握拍方式（惯用手）
        // 页面中可能没有直接的握拍信息，需要从其他地方获取
        // 暂时设置为默认值
        $playerData['handedness'] = 'RIGHT'; // 默认右手
        
        // 8. 尝试从简介中提取更多信息
        if (preg_match('/<td[^>]*>(.*?汉族.*?出生.*?)<\/td>/is', $html, $matches)) {
            $intro = strip_tags($matches[1]);
            
            // 从简介中提取出生日期（如果前面没提取到）
            if (empty($playerData['date_of_birth']) && preg_match('/(\d{4})年(\d{1,2})月(\d{1,2})日出生/u', $intro, $dateMatches)) {
                $year = $dateMatches[1];
                $month = str_pad($dateMatches[2], 2, '0', STR_PAD_LEFT);
                $day = str_pad($dateMatches[3], 2, '0', STR_PAD_LEFT);
                $playerData['date_of_birth'] = "{$year}-{$month}-{$day}";
            }
        }
        
        // 9. 记录原始HTML片段用于调试（可选）
        $playerData['_debug_info'] = [
            'has_avatar' => !empty($playerData['avatar_url']),
            'has_name' => !empty($playerData['name_cn']),
            'html_length' => strlen($html),
        ];
        
        Log::info('解析球员数据', [
            'sid' => $sid,
            'name_cn' => $playerData['name_cn'],
            'name_en' => $playerData['name_en'],
            'country' => $playerData['country_code'],
        ]);
        
        return $playerData;
    }
    
    /**
     * 清理和标准化球员数据
     * 
     * @param array $data
     * @return array
     */
    private function normalizePlayerData(array $data): array
    {
        // 清理空值
        foreach ($data as $key => $value) {
            if ($value === '' || $value === 'null') {
                $data[$key] = null;
            }
        }
        
        // 标准化国家代码
        if (!empty($data['country_code'])) {
            $data['country_code'] = strtoupper(substr($data['country_code'], 0, 3));
        }
        
        // 标准化性别
        if (!empty($data['gender'])) {
            $data['gender'] = strtoupper(substr($data['gender'], 0, 1));
            if (!in_array($data['gender'], ['M', 'F'])) {
                $data['gender'] = null;
            }
        }
        
        // 如果性别为空，尝试从名字推断
        if (empty($data['gender']) && !empty($data['name_en'])) {
            $data['gender'] = $this->guessGenderFromName($data['name_en'], $data['name_cn'] ?? '');
            if ($data['gender']) {
                Log::info('根据名字推断性别', [
                    'sid' => $data['sid'],
                    'name_en' => $data['name_en'],
                    'name_cn' => $data['name_cn'] ?? '',
                    'guessed_gender' => $data['gender']
                ]);
            }
        }
        
        // 如果还是为空，设置默认值（避免数据库错误）
        if (empty($data['gender'])) {
            $data['gender'] = 'M'; // 默认男性
            Log::warning('无法确定性别，使用默认值 M', [
                'sid' => $data['sid'],
                'name_en' => $data['name_en'] ?? '',
                'name_cn' => $data['name_cn'] ?? ''
            ]);
        }
        
        // 标准化握拍方式
        if (!empty($data['handedness'])) {
            $data['handedness'] = strtoupper($data['handedness']);
            if (!in_array($data['handedness'], ['LEFT', 'RIGHT'])) {
                $data['handedness'] = 'RIGHT'; // 默认右手
            }
        }
        
        return $data;
    }
    
    /**
     * 根据名字推断性别
     * 
     * @param string $nameEn 英文名
     * @param string $nameCn 中文名
     * @return string|null 'M' 或 'F'，无法判断返回 null
     */
    private function guessGenderFromName(string $nameEn, string $nameCn = ''): ?string
    {
        // 常见女性英文名关键词
        $femaleKeywords = [
            'Emily', 'Emma', 'Olivia', 'Ava', 'Sophia', 'Isabella', 'Mia', 'Charlotte',
            'Amelia', 'Harper', 'Evelyn', 'Abigail', 'Ella', 'Scarlett', 'Grace', 'Chloe',
            'Victoria', 'Riley', 'Aria', 'Lily', 'Aubrey', 'Zoey', 'Penelope', 'Hannah',
            'Layla', 'Nora', 'Zoe', 'Stella', 'Ellie', 'Hazel', 'Violet', 'Aurora',
            'Savannah', 'Audrey', 'Brooklyn', 'Bella', 'Claire', 'Skylar', 'Lucy', 'Paisley',
            'Everly', 'Anna', 'Caroline', 'Nova', 'Genesis', 'Emilia', 'Kennedy', 'Samantha',
            'Maya', 'Willow', 'Kinsley', 'Naomi', 'Aaliyah', 'Elena', 'Sarah', 'Ariana',
            'Allison', 'Gabriella', 'Alice', 'Madelyn', 'Cora', 'Ruby', 'Eva', 'Serenity',
            'Maria', 'Lisa', 'Jennifer', 'Linda', 'Susan', 'Karen', 'Nancy', 'Betty',
            'Margaret', 'Sandra', 'Ashley', 'Dorothy', 'Kimberly', 'Donna', 'Michelle',
            'Yanisa', 'Nafeesah', 'Sara', 'Natasha', 'Svetlana', 'Olga', 'Irina', 'Anastasia',
            // 亚洲女性名字
            'Yuki', 'Sakura', 'Ayaka', 'Nozomi', 'Akane', 'Misaki', 'Riko', 'Saina',
            'Sindhu', 'Tai', 'Chen', 'Wang', 'He', 'Huang', 'Jia', 'Li', 'Liu', 'Sun',
            // 泰国、印度等女性名字
            'Chuencharoen', 'Siraj', 'Priya', 'Anjali', 'Deepika', 'Sania', 'Shruti',
            'Aishwarya', 'Kavya', 'Meera', 'Pooja', 'Rani', 'Simran', 'Tanvi', 'Vani',
        ];
        
        // 常见男性英文名关键词
        $maleKeywords = [
            'Andre', 'Andrew', 'Anthony', 'Antonio', 'Alexander', 'Aaron', 'Adam', 'Adrian',
            'Aiden', 'Alan', 'Albert', 'Alejandro', 'Alex', 'Alexis', 'Andres', 'Angel',
            'Arthur', 'Austin', 'Ayden', 'Benjamin', 'Blake', 'Brandon', 'Brayden', 'Brian',
            'Bryan', 'Bryce', 'Caleb', 'Calvin', 'Camden', 'Cameron', 'Carlos', 'Carson',
            'Carter', 'Charles', 'Chase', 'Christian', 'Christopher', 'Colton', 'Connor',
            'Cooper', 'Daniel', 'David', 'Dominic', 'Dylan', 'Easton', 'Eli', 'Elias',
            'Elijah', 'Elliot', 'Eric', 'Ethan', 'Evan', 'Ezra', 'Gabriel', 'Gavin',
            'George', 'Grayson', 'Henry', 'Hudson', 'Hunter', 'Ian', 'Isaac', 'Isaiah',
            'Jack', 'Jackson', 'Jacob', 'James', 'Jason', 'Jaxon', 'Jaxson', 'Jayden',
            'Jeremiah', 'John', 'Jonathan', 'Jordan', 'Jose', 'Joseph', 'Joshua', 'Josiah',
            'Juan', 'Julian', 'Justin', 'Kayden', 'Kevin', 'Landon', 'Leo', 'Levi',
            'Liam', 'Lincoln', 'Logan', 'Lucas', 'Luis', 'Luke', 'Mason', 'Mateo',
            'Matthew', 'Maverick', 'Max', 'Michael', 'Miles', 'Nathan', 'Nathaniel',
            'Nicholas', 'Noah', 'Nolan', 'Oliver', 'Owen', 'Parker', 'Patrick', 'Robert',
            'Ryan', 'Samuel', 'Sebastian', 'Thomas', 'Timothy', 'Tyler', 'William',
            'Vladislav', 'Vladimir', 'Viktor', 'Sergei', 'Dmitry', 'Andrei', 'Mikhail',
            'Timotius', 'Muhammad', 'Ahmad', 'Hassan', 'Hussein', 'Ali', 'Omar', 'Yusuf',
            // 印尼、俄罗斯等男性名字
            'Tololiu', 'Chernikov', 'Aleksandr', 'Pavel', 'Nikolai', 'Ivan', 'Artem',
            'Maxim', 'Roman', 'Kirill', 'Denis', 'Stanislav', 'Oleg', 'Yuri', 'Boris',
        ];
        
        // 检查英文名
        foreach ($femaleKeywords as $keyword) {
            if (stripos($nameEn, $keyword) !== false) {
                return 'F';
            }
        }
        
        foreach ($maleKeywords as $keyword) {
            if (stripos($nameEn, $keyword) !== false) {
                return 'M';
            }
        }
        
        // 检查中文名（简单规则：某些字通常用于女性名）
        if (!empty($nameCn)) {
            $femaleChineseChars = ['娜', '莎', '丽', '美', '雅', '妮', '婷', '芳', '琳', '萍', '艳', '玲', '静', '敏', '秀', '英', '华', '兰', '梅', '红', '霞', '凤', '珍', '春', '菊', '云', '燕', '月', '莉', '慧', '洁', '佳', '欣', '颖', '倩', '茹', '娟', '瑶', '蓉', '薇', '嫣', '妮', '萨', '菲', '西'];
            foreach ($femaleChineseChars as $char) {
                if (mb_strpos($nameCn, $char) !== false) {
                    return 'F';
                }
            }
            
            // 男性中文名常见字
            $maleChineseChars = ['强', '刚', '伟', '勇', '军', '杰', '超', '波', '涛', '鹏', '磊', '斌', '辉', '龙', '峰', '浩', '宇', '飞', '彬', '凯', '烈', '迪', '夫', '拉', '尔', '德'];
            foreach ($maleChineseChars as $char) {
                if (mb_strpos($nameCn, $char) !== false) {
                    return 'M';
                }
            }
        }
        
        // 记录无法判断的情况
        Log::debug('无法从名字推断性别', [
            'name_en' => $nameEn,
            'name_cn' => $nameCn
        ]);
        
        return null; // 无法判断
    }
    
    /**
     * 保存球员数据到数据库
     * 
     * @param array $data
     * @return Player
     */
    private function savePlayerToDb(array $data): Player
    {
        // 移除调试信息
        unset($data['_debug_info']);
        
        // 使用 updateOrCreate 避免重复插入
        return Player::createOrUpdateBySid($data);
    }
    
    /**
     * 抓取新增的球员（大于数据库最大sid的球员）
     * 
     * @param int $endSid 结束ID（默认当前最大sid + 100）
     * @param bool $saveToDb 是否保存到数据库
     * @return array
     */
    public function fetchNewPlayers(?int $endSid = null, bool $saveToDb = true): array
    {
        // 获取数据库中最大的sid
        $maxSid = Player::getMaxSid();
        $startSid = $maxSid + 1;
        
        // 如果没有指定结束ID，默认抓取100个
        if ($endSid === null) {
            $endSid = $startSid + 99;
        }
        
        Log::info('开始抓取新增球员', [
            'max_sid_in_db' => $maxSid,
            'start_sid' => $startSid,
            'end_sid' => $endSid
        ]);
        
        if ($startSid > $endSid) {
            return [
                'success' => true,
                'message' => '没有新增球员需要抓取',
                'data' => [
                    'max_sid_in_db' => $maxSid,
                    'total' => 0,
                    'success_count' => 0,
                    'fail_count' => 0,
                    'players' => []
                ]
            ];
        }
        
        return $this->fetchPlayers($startSid, $endSid, $saveToDb);
    }
    
    /**
     * 智能抓取：从数据库最大sid+1开始，直到遇到"没有此球星信息"为止
     * 
     * @param bool $saveToDb 是否保存到数据库
     * @param int $maxConsecutiveFails 连续失败多少次后停止（默认10次）
     * @param callable|null $progressCallback 进度回调函数
     * @return array
     */
    public function fetchUntilNoPlayer(bool $saveToDb = true, int $maxConsecutiveFails = 10, ?callable $progressCallback = null): array
    {
        // 获取数据库中最大的sid
        $maxSid = Player::getMaxSid();
        $startSid = $maxSid + 1;
        $currentSid = $startSid;
        
        $results = [];
        $successCount = 0;
        $failCount = 0;
        $consecutiveFails = 0;
        
        Log::info('开始智能抓取球员', [
            'max_sid_in_db' => $maxSid,
            'start_sid' => $startSid,
            'max_consecutive_fails' => $maxConsecutiveFails
        ]);
        
        while ($consecutiveFails < $maxConsecutiveFails) {
            $result = $this->fetchPlayer($currentSid, $saveToDb);
            
            if ($result['success'] && $this->isValidPlayer($result['data'])) {
                $successCount++;
                $consecutiveFails = 0; // 重置连续失败计数
                
                $playerName = $result['data']['name_cn'] ?? $result['data']['name_en'] ?? 'Unknown';
                Log::info("成功抓取球员 SID: {$currentSid}", ['name' => $playerName]);
                
                // 调用进度回调
                if ($progressCallback) {
                    $progressCallback([
                        'sid' => $currentSid,
                        'name' => $playerName,
                        'country' => $result['data']['country_code'] ?? '',
                        'success' => true,
                        'total_success' => $successCount,
                        'total_fail' => $failCount
                    ]);
                }
            } else {
                $failCount++;
                $consecutiveFails++;
                Log::warning("抓取失败或无效球员 SID: {$currentSid}", [
                    'consecutive_fails' => $consecutiveFails
                ]);
                
                // 调用进度回调
                if ($progressCallback) {
                    $progressCallback([
                        'sid' => $currentSid,
                        'name' => null,
                        'country' => null,
                        'success' => false,
                        'total_success' => $successCount,
                        'total_fail' => $failCount,
                        'consecutive_fails' => $consecutiveFails
                    ]);
                }
            }
            
            $results[] = [
                'sid' => $currentSid,
                'success' => $result['success'],
                'data' => $result['data']
            ];
            
            $currentSid++;
            
            // 避免请求过快，固定休眠1秒
            sleep(1);
            
            // 如果连续失败次数达到阈值，停止抓取
            if ($consecutiveFails >= $maxConsecutiveFails) {
                Log::info("连续失败{$maxConsecutiveFails}次，停止抓取", [
                    'last_sid' => $currentSid - 1
                ]);
                break;
            }
        }
        
        Log::info('智能抓取完成', [
            'start_sid' => $startSid,
            'end_sid' => $currentSid - 1,
            'total' => count($results),
            'success' => $successCount,
            'fail' => $failCount
        ]);
        
        return [
            'success' => true,
            'message' => "抓取完成，成功: {$successCount}, 失败: {$failCount}",
            'data' => [
                'start_sid' => $startSid,
                'end_sid' => $currentSid - 1,
                'total' => count($results),
                'success_count' => $successCount,
                'fail_count' => $failCount,
                'players' => $results
            ]
        ];
    }
    
    /**
     * 检查是否为有效的球员数据
     * 
     * @param array $data
     * @return bool
     */
    private function isValidPlayer(array $data): bool
    {
        // 至少要有姓名才算有效
        return !empty($data['name_cn']) || !empty($data['name_en']);
    }
}

