path = 'C:/xampp/htdocs/classhub/src/helpers/functions.php'
f = open(path, 'r', encoding='utf-8')
c = f.read()
f.close()
c = c.replace(
    """function requireCsrf(): void {
    // CSRF disabled for testing
    return;
}""",
    """function requireCsrf(): void {
    $body = getJsonBody();
    $token = $_POST['csrf_token'] ?? $body['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verifyCsrf($token)) {
        http_response_code(403);
        jsonResponse(['success' => false, 'message' => 'Invalid security token. Please refresh.']);
    }
}"""
)
f = open(path, 'w', encoding='utf-8')
f.write(c)
f.close()

# Also send CSRF token as a header from JS
path2 = 'C:/xampp/htdocs/classhub/assets/js/app.js'
f = open(path2, 'r', encoding='utf-8')
c = f.read()
f.close()
c = c.replace(
    """  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify(data),
  });""",
    """  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': window.CSRF_TOKEN || '' },
    body: JSON.stringify(data),
  });"""
)
f = open(path2, 'w', encoding='utf-8')
f.write(c)
f.close()
print('Done!')
