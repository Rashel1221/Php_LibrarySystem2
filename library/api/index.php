<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

require_once "../includes/config.php";

$method = $_SERVER["REQUEST_METHOD"];
$pathInfo = $_SERVER["PATH_INFO"] ?? "";

if ($pathInfo) {
    $parts = explode("/", trim($pathInfo, "/"));
    $resource = $parts[0] ?? null;
    $id = $parts[1] ?? null;
} else {
    $uri = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
    $parts = explode("/", trim($uri, "/"));
    $apiIndex = array_search("api", $parts);
    $resource = $parts[$apiIndex + 1] ?? null;
    $id = $parts[$apiIndex + 2] ?? null;
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function getJsonInput() {
    $data = json_decode(file_get_contents("php://input"), true);
    return is_array($data) ? $data : [];
}

function findBookByName($bookName) {
    global $dbh;
    $sql = "SELECT id, BookName, isIssued FROM tblbooks WHERE BookName = :bookName LIMIT 1";
    $query = $dbh->prepare($sql);
    $query->bindParam(":bookName", $bookName, PDO::PARAM_STR);
    $query->execute();
    return $query->fetch(PDO::FETCH_ASSOC);
}

function issueBookToStudent($bookId, $studentId) {
    global $dbh;

    $checkBook = $dbh->prepare("SELECT id, isIssued FROM tblbooks WHERE id = :bookId");
    $checkBook->bindParam(":bookId", $bookId, PDO::PARAM_INT);
    $checkBook->execute();
    $book = $checkBook->fetch(PDO::FETCH_ASSOC);

    if (!$book) jsonResponse(["message" => "Book not found"], 404);
    if ((int)$book["isIssued"] === 1) jsonResponse(["message" => "Book is already issued"], 400);

    $checkStudent = $dbh->prepare("SELECT id FROM tblstudents WHERE StudentId = :studentId");
    $checkStudent->bindParam(":studentId", $studentId, PDO::PARAM_STR);
    $checkStudent->execute();
    if ($checkStudent->rowCount() === 0) jsonResponse(["message" => "Student not found"], 404);

    $dbh->beginTransaction();
    try {
        $issueSql = "INSERT INTO tblissuedbookdetails (BookId, StudentID, RetrunStatus) VALUES (:bookId, :studentId, 0)";
        $issue = $dbh->prepare($issueSql);
        $issue->bindParam(":bookId", $bookId, PDO::PARAM_INT);
        $issue->bindParam(":studentId", $studentId, PDO::PARAM_STR);
        $issue->execute();

        $updateBook = $dbh->prepare("UPDATE tblbooks SET isIssued = 1 WHERE id = :bookId");
        $updateBook->bindParam(":bookId", $bookId, PDO::PARAM_INT);
        $updateBook->execute();

        $dbh->commit();
        jsonResponse(["message" => "Book issued successfully"], 201);
    } catch (Exception $e) {
        $dbh->rollBack();
        jsonResponse(["message" => "Failed to issue book", "error" => $e->getMessage()], 500);
    }
}

function returnBookFromStudent($bookId, $studentId, $fine) {
    global $dbh;

    $sql = "SELECT id FROM tblissuedbookdetails WHERE BookId = :bookId AND StudentID = :studentId AND (RetrunStatus = 0 OR RetrunStatus IS NULL) ORDER BY id DESC LIMIT 1";
    $query = $dbh->prepare($sql);
    $query->bindParam(":bookId", $bookId, PDO::PARAM_INT);
    $query->bindParam(":studentId", $studentId, PDO::PARAM_STR);
    $query->execute();
    $issue = $query->fetch(PDO::FETCH_ASSOC);
    if (!$issue) jsonResponse(["message" => "Active issue record not found"], 404);

    $issueId = $issue["id"];
    $dbh->beginTransaction();
    try {
        $returnSql = "UPDATE tblissuedbookdetails SET RetrunStatus = 1, fine = :fine, ReturnDate = NOW() WHERE id = :issueId";
        $return = $dbh->prepare($returnSql);
        $return->bindParam(":fine", $fine, PDO::PARAM_INT);
        $return->bindParam(":issueId", $issueId, PDO::PARAM_INT);
        $return->execute();

        $bookSql = "UPDATE tblbooks SET isIssued = 0 WHERE id = :bookId";
        $book = $dbh->prepare($bookSql);
        $book->bindParam(":bookId", $bookId, PDO::PARAM_INT);
        $book->execute();

        $dbh->commit();
        jsonResponse(["message" => "Book returned successfully"]);
    } catch (Exception $e) {
        $dbh->rollBack();
        jsonResponse(["message" => "Failed to return book", "error" => $e->getMessage()], 500);
    }
}

if ($method === "GET" && $resource === "students" && $id) {
    global $dbh;
    $sql = "SELECT StudentId, FullName, EmailId, MobileNumber, Status FROM tblstudents WHERE StudentId = :studentId";
    $query = $dbh->prepare($sql);
    $query->bindParam(":studentId", $id, PDO::PARAM_STR);
    $query->execute();
    $student = $query->fetch(PDO::FETCH_ASSOC);
    if (!$student) jsonResponse(["message" => "Student not found"], 404);
    jsonResponse($student);
}

if ($method === "POST" && $resource === "students" && $id === "sync") {
    global $dbh;
    $data = getJsonInput();
    $studentId = $data["studentId"] ?? null;
    $fullName = $data["fullName"] ?? null;
    $email = $data["email"] ?? "";
    $mobile = $data["mobile"] ?? "";
    $password = md5($data["password"] ?? "123456");

    if (!$studentId || !$fullName) jsonResponse(["message" => "studentId and fullName are required"], 400);

    $checkSql = "SELECT id FROM tblstudents WHERE StudentId = :studentId";
    $check = $dbh->prepare($checkSql);
    $check->bindParam(":studentId", $studentId, PDO::PARAM_STR);
    $check->execute();

    if ($check->rowCount() > 0) {
        $sql = "UPDATE tblstudents SET FullName = :fullName, EmailId = :email, MobileNumber = :mobile, Status = 1 WHERE StudentId = :studentId";
        $status = 200;
        $message = "Student updated successfully";
    } else {
        $sql = "INSERT INTO tblstudents (StudentId, FullName, EmailId, MobileNumber, Password, Status) VALUES (:studentId, :fullName, :email, :mobile, :password, 1)";
        $status = 201;
        $message = "Student created successfully";
    }

    $query = $dbh->prepare($sql);
    $query->bindParam(":studentId", $studentId, PDO::PARAM_STR);
    $query->bindParam(":fullName", $fullName, PDO::PARAM_STR);
    $query->bindParam(":email", $email, PDO::PARAM_STR);
    $query->bindParam(":mobile", $mobile, PDO::PARAM_STR);
    if ($status === 201) $query->bindParam(":password", $password, PDO::PARAM_STR);
    $query->execute();
    jsonResponse(["message" => $message], $status);
}

if ($method === "GET" && $resource === "books") {
    global $dbh;
    $sql = "SELECT b.id, b.BookName, b.ISBNNumber, b.BookPrice, b.isIssued, c.CategoryName, a.AuthorName FROM tblbooks b LEFT JOIN tblcategory c ON c.id = b.CatId LEFT JOIN tblauthors a ON a.id = b.AuthorId ORDER BY b.id DESC";
    $query = $dbh->prepare($sql);
    $query->execute();
    jsonResponse($query->fetchAll(PDO::FETCH_ASSOC));
}

if ($method === "POST" && $resource === "issues" && $id === "by-book-name") {
    $data = getJsonInput();
    $bookName = $data["bookName"] ?? null;
    $studentId = $data["studentId"] ?? null;
    if (!$bookName || !$studentId) jsonResponse(["message" => "bookName and studentId are required"], 400);
    $book = findBookByName($bookName);
    if (!$book) jsonResponse(["message" => "Book not found"], 404);
    issueBookToStudent((int)$book["id"], $studentId);
}

if ($method === "POST" && $resource === "issues") {
    $data = getJsonInput();
    $bookId = $data["bookId"] ?? null;
    $studentId = $data["studentId"] ?? null;
    if (!$bookId || !$studentId) jsonResponse(["message" => "bookId and studentId are required"], 400);
    issueBookToStudent((int)$bookId, $studentId);
}

if ($method === "POST" && $resource === "returns" && $id === "by-book-name") {
    $data = getJsonInput();
    $bookName = $data["bookName"] ?? null;
    $studentId = $data["studentId"] ?? null;
    $fine = $data["fine"] ?? 0;
    if (!$bookName || !$studentId) jsonResponse(["message" => "bookName and studentId are required"], 400);
    $book = findBookByName($bookName);
    if (!$book) jsonResponse(["message" => "Book not found"], 404);
    returnBookFromStudent((int)$book["id"], $studentId, (int)$fine);
}

if ($method === "POST" && $resource === "returns") {
    $data = getJsonInput();
    $bookId = $data["bookId"] ?? null;
    $studentId = $data["studentId"] ?? null;
    $fine = $data["fine"] ?? 0;
    if (!$bookId || !$studentId) jsonResponse(["message" => "bookId and studentId are required"], 400);
    returnBookFromStudent((int)$bookId, $studentId, (int)$fine);
}

if ($method === "GET" && $resource === "issued-books") {
    global $dbh;

    $sql = "SELECT 
            ib.id,
            ib.BookId,
            ib.StudentID,
            ib.IssuesDate,
            ib.RetrunStatus,
            s.FullName AS student_name,
            b.BookName AS book_name,
            b.ISBNNumber AS isbn
        FROM tblissuedbookdetails ib
        JOIN tblstudents s ON s.StudentId = ib.StudentID
        JOIN tblbooks b ON b.id = ib.BookId
        WHERE ib.RetrunStatus = 0 OR ib.RetrunStatus IS NULL
        ORDER BY ib.IssuesDate DESC";

    $query = $dbh->prepare($sql);
    $query->execute();

    jsonResponse($query->fetchAll(PDO::FETCH_ASSOC));
}

jsonResponse(["message" => "Endpoint not found"], 404);
