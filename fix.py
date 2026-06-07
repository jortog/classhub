path = 'C:/xampp/htdocs/classhub/src/models/SubjectModel.php'
f = open(path, 'r', encoding='utf-8')
c = f.read()
f.close()
c = c.replace(
    "    public static function create(array $data): int {",
    """    private static function autoRoom(string $code): string {
        $code = strtoupper(trim($code));
        $minor = ['GEED','GE','FIL','ENG','PE','NSTP','HUM','STS'];
        $isMinor = false;
        foreach ($minor as $prefix) {
            if (str_starts_with($code, $prefix)) { $isMinor = true; break; }
        }
        if ($isMinor) {
            $floor = rand(0,1) ? '4' : '5';
            $building = rand(0,1) ? 'E' : 'W';
            $room = rand(1,9);
            return $building . $floor . '0' . $room;
        } else {
            $room = rand(1,9);
            return 'S50' . $room;
        }
    }

    public static function create(array $data): int {"""
)
c = c.replace(
    "            $data['schedule'] ?? null,\n            $data['room'] ?? null,",
    "            $data['schedule'] ?? null,\n            $data['room'] ?? self::autoRoom($data['subject_code'] ?? ''),",
)
f = open(path, 'w', encoding='utf-8')
f.write(c)
f.close()
print('Done!')
