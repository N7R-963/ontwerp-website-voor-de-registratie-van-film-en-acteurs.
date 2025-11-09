<?php
//Database configuratie
class Database {
    private $host = "localhost";
    private $db_name = "film_acteur_db";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connectie fout: " . $exception->getMessage();
        }
        return $this->conn;
    }
}

//Film Model
class Film {
    private $conn;
    private $table_name = "films";

    public $id;
    public $naam;
    public $genre;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (naam, genre) VALUES (:naam, :genre)";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":naam", $this->naam);
        $stmt->bindParam(":genre", $this->genre);

        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }
}

//Acteur Model
class Acteur {
    private $conn;
    private $table_name = "acteurs";

    public $id;
    public $naam;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (naam) VALUES (:naam)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":naam", $this->naam);

        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY naam ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }
}

//Koppeltabel Model
class FilmActeur {
    private $conn;
    private $table_name = "film_acteur";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function koppel($film_id, $acteur_id) {
        $query = "INSERT IGNORE INTO " . $this->table_name . " (film_id, acteur_id) VALUES (:film_id, :acteur_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":film_id", $film_id);
        $stmt->bindParam(":acteur_id", $acteur_id);
        return $stmt->execute();
    }

    public function ontkoppel($film_id, $acteur_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE film_id = :film_id AND acteur_id = :acteur_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":film_id", $film_id);
        $stmt->bindParam(":acteur_id", $acteur_id);
        return $stmt->execute();
    }

    public function getActeursVoorFilm($film_id) {
        $query = "SELECT a.* FROM acteurs a 
                  INNER JOIN " . $this->table_name . " fa ON a.id = fa.acteur_id 
                  WHERE fa.film_id = :film_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":film_id", $film_id);
        $stmt->execute();
        return $stmt;
    }

    public function getAlleKoppelingen() {
        $query = "SELECT f.id as film_id, f.naam as film_naam, f.genre, 
                         a.id as acteur_id, a.naam as acteur_naam
                  FROM films f
                  LEFT JOIN " . $this->table_name . " fa ON f.id = fa.film_id
                  LEFT JOIN acteurs a ON fa.acteur_id = a.id
                  ORDER BY f.naam, a.naam";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}

// Initialiseer database en models
$database = new Database();
$db = $database->getConnection();

$film = new Film($db);
$acteur = new Acteur($db);
$filmActeur = new FilmActeur($db);

// Handle POST requests
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_film':
                if (!empty($_POST['film_naam']) && !empty($_POST['film_genre'])) {
                    $film->naam = strtoupper(htmlspecialchars($_POST['film_naam']));
                    $film->genre = htmlspecialchars($_POST['film_genre']);
                    if ($film->create()) {
                        $message = "Film succesvol toegevoegd!";
                    } else {
                        $error = "Fout bij toevoegen film.";
                    }
                } else {
                    $error = "Vul alle velden in.";
                }
                break;

            case 'add_acteur':
                if (!empty($_POST['acteur_naam'])) {
                    $acteur->naam = htmlspecialchars($_POST['acteur_naam']);
                    if ($acteur->create()) {
                        $message = "Acteur succesvol toegevoegd!";
                    } else {
                        $error = "Fout bij toevoegen acteur.";
                    }
                } else {
                    $error = "Vul de acteursnaam in.";
                }
                break;

            case 'koppel':
                if (!empty($_POST['film_id']) && !empty($_POST['acteur_ids'])) {
                    $film_id = $_POST['film_id'];
                    $acteur_ids = $_POST['acteur_ids'];
                    $success = true;
                    foreach ($acteur_ids as $acteur_id) {
                        if (!$filmActeur->koppel($film_id, $acteur_id)) {
                            $success = false;
                        }
                    }
                    if ($success) {
                        $message = "Koppeling(en) succesvol opgeslagen!";
                    } else {
                        $error = "Fout bij koppelen.";
                    }
                } else {
                    $error = "Selecteer een film en minimaal één acteur.";
                }
                break;

            case 'delete_film':
                if (!empty($_POST['film_id'])) {
                    $film->id = $_POST['film_id'];
                    if ($film->delete()) {
                        $message = "Film verwijderd!";
                    }
                }
                break;

            case 'delete_acteur':
                if (!empty($_POST['acteur_id'])) {
                    $acteur->id = $_POST['acteur_id'];
                    if ($acteur->delete()) {
                        $message = "Acteur verwijderd!";
                    }
                }
                break;

            case 'ontkoppel':
                if (!empty($_POST['film_id']) && !empty($_POST['acteur_id'])) {
                    if ($filmActeur->ontkoppel($_POST['film_id'], $_POST['acteur_id'])) {
                        $message = "Koppeling verwijderd!";
                    }
                }
                break;
        }
    }
}

// Get current page
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

// Get all data
$films_stmt = $film->readAll();
$acteurs_stmt = $acteur->readAll();

$genres = ['Actie', 'Komedie', 'Drama', 'Horror', 'Sci-Fi', 'Thriller', 'Romance'];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Film & Acteur Registratie Systeem</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
        }
        .header {
            background-color: #0066cc;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .nav {
            background-color: white;
            padding: 10px 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            gap: 10px;
        }
        .nav button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            background-color: #e0e0e0;
            color: #333;
        }
        .nav button:hover {
            background-color: #d0d0d0;
        }
        .nav button.active {
            background-color: #0066cc;
            color: white;
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #0066cc;
        }
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        .btn-primary {
            background-color: #0066cc;
            color: white;
        }
        .btn-primary:hover {
            background-color: #0052a3;
        }
        .btn-secondary {
            background-color: #999;
            color: white;
        }
        .btn-secondary:hover {
            background-color: #777;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
            padding: 5px 10px;
            font-size: 12px;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .list-item {
            padding: 15px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .checkbox-group {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            max-height: 300px;
            overflow-y: auto;
        }
        .checkbox-item {
            padding: 8px;
            margin-bottom: 5px;
        }
        .checkbox-item:hover {
            background-color: #f8f9fa;
        }
        .checkbox-item input {
            margin-right: 10px;
        }
        .home-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        .home-card {
            padding: 40px;
            text-align: center;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }
        .home-card:hover {
            transform: translateY(-5px);
        }
        .home-card.blue {
            background-color: #0066cc;
        }
        .home-card.gray {
            background-color: #999;
        }
        .overzicht-item {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 15px;
        }
        .overzicht-item h3 {
            margin-bottom: 10px;
            color: #333;
        }
        .overzicht-item .genre {
            color: #666;
            margin-bottom: 15px;
        }
        .tag {
            display: inline-block;
            background-color: #e9ecef;
            padding: 5px 15px;
            border-radius: 20px;
            margin: 5px;
            font-size: 14px;
        }
        .tag button {
            margin-left: 10px;
            background: none;
            border: none;
            color: #dc3545;
            cursor: pointer;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>FILM & ACTEUR REGISTRATIE SYSTEEM</h1>
    </div>

    <div class="nav">
        <form method="GET" style="display: contents;">
            <button type="submit" name="page" value="home" class="<?= $page === 'home' ? 'active' : '' ?>">Home</button>
            <button type="submit" name="page" value="films" class="<?= $page === 'films' ? 'active' : '' ?>">Films</button>
            <button type="submit" name="page" value="acteurs" class="<?= $page === 'acteurs' ? 'active' : '' ?>">Acteurs</button>
            <button type="submit" name="page" value="koppelen" class="<?= $page === 'koppelen' ? 'active' : '' ?>">Koppelen</button>
            <button type="submit" name="page" value="overzicht" class="<?= $page === 'overzicht' ? 'active' : '' ?>">Overzicht</button>
        </form>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="message success"><?= $message ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="message error"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($page === 'home'): ?>
            <div class="card">
                <h2>Welkom bij het Film & Acteur Registratie Systeem</h2>
                <p style="text-align: center; color: #666; margin-bottom: 40px;">Kies een optie uit het menu:</p>
                <div class="home-grid">
                    <a href="?page=films" style="text-decoration: none;">
                        <div class="home-card blue">Film Toevoegen</div>
                    </a>
                    <a href="?page=acteurs" style="text-decoration: none;">
                        <div class="home-card gray">Acteur Toevoegen</div>
                    </a>
                    <a href="?page=koppelen" style="text-decoration: none;">
                        <div class="home-card gray">Acteur Koppelen</div>
                    </a>
                    <a href="?page=overzicht" style="text-decoration: none;">
                        <div class="home-card blue">Overzicht</div>
                    </a>
                </div>
            </div>

        <?php elseif ($page === 'films'): ?>
            <div class="card">
                <h2>NIEUWE FILM TOEVOEGEN</h2>
                <form method="POST" style="max-width: 600px; margin: 0 auto;">
                    <input type="hidden" name="action" value="add_film">
                    <div class="form-group">
                        <label>Filmnaam: *</label>
                        <input type="text" name="film_naam" required>
                    </div>
                    <div class="form-group">
                        <label>Genre: *</label>
                        <select name="film_genre" required>
                            <option value="">Selecteer genre</option>
                            <?php foreach ($genres as $g): ?>
                                <option value="<?= $g ?>"><?= $g ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">Film Toevoegen</button>
                        <button type="reset" class="btn btn-secondary">Annuleren</button>
                    </div>
                </form>

                <div style="margin-top: 40px; padding-top: 40px; border-top: 2px solid #eee;">
                    <h3>Bestaande Films (<?= $films_stmt->rowCount() ?>)</h3>
                    <?php while ($f = $films_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                        <div class="list-item">
                            <div>
                                <strong><?= htmlspecialchars($f['naam']) ?></strong>
                                <span style="color: #666; margin-left: 15px;">(<?= htmlspecialchars($f['genre']) ?>)</span>
                            </div>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Weet je zeker dat je deze film wilt verwijderen?');">
                                <input type="hidden" name="action" value="delete_film">
                                <input type="hidden" name="film_id" value="<?= $f['id'] ?>">
                                <button type="submit" class="btn-danger">Verwijder</button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

        <?php elseif ($page === 'acteurs'): ?>
            <div class="card">
                <h2>NIEUWE ACTEUR TOEVOEGEN</h2>
                <form method="POST" style="max-width: 600px; margin: 0 auto;">
                    <input type="hidden" name="action" value="add_acteur">
                    <div class="form-group">
                        <label>Acteursnaam: *</label>
                        <input type="text" name="acteur_naam" required>
                    </div>
                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">Acteur Toevoegen</button>
                        <button type="reset" class="btn btn-secondary">Annuleren</button>
                    </div>
                </form>

                <div style="margin-top: 40px; padding-top: 40px; border-top: 2px solid #eee;">
                    <h3>BESTAANDE ACTEURS: (<?= $acteurs_stmt->rowCount() ?>)</h3>
                    <?php while ($a = $acteurs_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                        <div class="list-item">
                            <div><?= htmlspecialchars($a['naam']) ?></div>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Weet je zeker dat je deze acteur wilt verwijderen?');">
                                <input type="hidden" name="action" value="delete_acteur">
                                <input type="hidden" name="acteur_id" value="<?= $a['id'] ?>">
                                <button type="submit" class="btn-danger">Verwijder</button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

        <?php elseif ($page === 'koppelen'): ?>
            <div class="card">
                <h2>ACTEUR KOPPELEN AAN FILM</h2>
                <form method="POST" style="max-width: 800px; margin: 0 auto;">
                    <input type="hidden" name="action" value="koppel">
                    <div class="form-group">
                        <label>Selecteer Film: *</label>
                        <select name="film_id" required>
                            <option value="">Kies een film</option>
                            <?php 
                            $films_stmt2 = $film->readAll();
                            while ($f = $films_stmt2->fetch(PDO::FETCH_ASSOC)): 
                            ?>
                                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['naam']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Selecteer Acteurs: * (meerdere mogelijk)</label>
                        <div class="checkbox-group">
                            <?php 
                            $acteurs_stmt2 = $acteur->readAll();
                            while ($a = $acteurs_stmt2->fetch(PDO::FETCH_ASSOC)): 
                            ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" name="acteur_ids[]" value="<?= $a['id'] ?>" id="acteur_<?= $a['id'] ?>">
                                    <label for="acteur_<?= $a['id'] ?>" style="display: inline; font-weight: normal;"><?= htmlspecialchars($a['naam']) ?></label>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">Koppeling Opslaan</button>
                        <button type="reset" class="btn btn-secondary">Annuleren</button>
                    </div>
                </form>
            </div>

        <?php elseif ($page === 'overzicht'): ?>
            <div class="card">
                <h2>OVERZICHT FILMS EN ACTEURS</h2>
                <?php
                $koppelingen_stmt = $filmActeur->getAlleKoppelingen();
                $films_data = [];
                while ($row = $koppelingen_stmt->fetch(PDO::FETCH_ASSOC)) {
                    $film_id = $row['film_id'];
                    if (!isset($films_data[$film_id])) {
                        $films_data[$film_id] = [
                            'naam' => $row['film_naam'],
                            'genre' => $row['genre'],
                            'acteurs' => []
                        ];
                    }
                    if ($row['acteur_id']) {
                        $films_data[$film_id]['acteurs'][] = [
                            'id' => $row['acteur_id'],
                            'naam' => $row['acteur_naam']
                        ];
                    }
                }

                foreach ($films_data as $film_id => $film_data):
                ?>
                    <div class="overzicht-item">
                        <h3><?= htmlspecialchars($film_data['naam']) ?> <span style="font-weight: normal; color: #666;">(<?= htmlspecialchars($film_data['genre']) ?>)</span></h3>
                        <div class="genre">
                            Acteurs: <?= count($film_data['acteurs']) > 0 ? implode(', ', array_column($film_data['acteurs'], 'naam')) : 'Geen acteurs gekoppeld' ?>
                        </div>
                        <?php if (count($film_data['acteurs']) > 0): ?>
                            <div>
                                <?php foreach ($film_data['acteurs'] as $a): ?>
                                    <span class="tag">
                                        <?= htmlspecialchars($a['naam']) ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Koppeling verwijderen?');">
                                            <input type="hidden" name="action" value="ontkoppel">
                                            <input type="hidden" name="film_id" value="<?= $film_id ?>">
                                            <input type="hidden" name="acteur_id" value="<?= $a['id'] ?>">
                                            <button type="submit">×</button>
                                        </form>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Auto-hide messages after 3 seconden
        setTimeout(function() {
            const messages = document.querySelectorAll('.message');
            messages.forEach(msg => {
                msg.style.transition = 'opacity 0.5s';
                msg.style.opacity = '0';
                setTimeout(() => msg.remove(), 500);
            });
        }, 3000);
    </script>
</body>
</html>