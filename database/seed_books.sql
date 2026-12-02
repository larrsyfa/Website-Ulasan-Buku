USE reviewbuku;

ALTER TABLE books
  ADD COLUMN jumlah_halaman INT UNSIGNED NULL AFTER cover,
  ADD COLUMN tahun_terbit SMALLINT UNSIGNED NULL AFTER jumlah_halaman,
  ADD COLUMN penerbit VARCHAR(100) NULL AFTER tahun_terbit;

ALTER TABLE users
  ADD COLUMN bio TEXT NULL AFTER role;

CREATE TABLE IF NOT EXISTS review_likes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  review_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_review_user_like (review_id, user_id),
  CONSTRAINT fk_like_review FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE,
  CONSTRAINT fk_like_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

USE reviewbuku;

-- Opsional: aktifkan baris di bawah ini jika ingin membersihkan data lama sebelum memasukkan 80 buku baru
-- SET FOREIGN_KEY_CHECKS = 0;
-- TRUNCATE TABLE review_likes;
-- TRUNCATE TABLE reviews;
-- TRUNCATE TABLE books;
-- SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO books (judul, penulis, genre, tahun_terbit, jumlah_halaman, penerbit, sinopsis, cover) VALUES
-- 1. FANTASY (10 buku)
('The Hobbit', 'J.R.R. Tolkien', 'Fantasy', 1937, 310, 'George Allen & Unwin', 'Perjalanan tak terduga Bilbo Baggins bersama sekelompok kurcaci untuk merebut kembali harta karun yang dijaga naga Smaug.', NULL),
('Harry Potter and the Sorcerer''s Stone', 'J.K. Rowling', 'Fantasy', 1997, 309, 'Bloomsbury', 'Anak yatim piatu yang baru mengetahui dirinya penyihir memulai tahun pertamanya di sekolah sihir Hogwarts.', NULL),
('A Game of Thrones', 'George R.R. Martin', 'Fantasy', 1996, 694, 'Bantam Spectra', 'Perebutan takhta besi di Westeros memanas di tengah intrik keluarga bangsawan dan ancaman musim dingin panjang.', NULL),
('The Name of the Wind', 'Patrick Rothfuss', 'Fantasy', 2007, 662, 'DAW Books', 'Kisah hidup Kvothe, musisi dan penyihir legendaris yang menceritakan masa lalunya dari pengembara hingga murid akademi sihir.', NULL),
('Mistborn: The Final Empire', 'Brandon Sanderson', 'Fantasy', 2006, 541, 'Tor Books', 'Di dunia abu tempat penguasa abadi berkuasa, sekelompok pencuri merencanakan kudeta mustahil.', NULL),
('Percy Jackson & The Olympians: The Lightning Thief', 'Rick Riordan', 'Fantasy', 2005, 377, 'Miramax Books', 'Remaja modern menyadari dirinya adalah anak dewa Yunani dan harus menemukan petir Zeus yang hilang.', NULL),
('The Priory of the Orange Tree', 'Samantha Shannon', 'Fantasy', 2019, 848, 'Bloomsbury', 'Di dunia yang terbelah antara timur dan barat, naga dan rahasia kuno mengancam peradaban.', NULL),
('Bumi', 'Tere Liye', 'Fantasy', 2014, 440, 'Gramedia Pustaka Utama', 'Raib, gadis biasa dengan kemampuan menghilang, terseret ke dunia paralel bersama Seli dan Ali.', NULL),
('The Way of Kings', 'Brandon Sanderson', 'Fantasy', 2010, 1007, 'Tor Books', 'Di dunia Roshar yang dilanda badai dahsyat, seorang mantan budak, bangsawan, dan sarjana muda terhubung dalam perang kuno.', NULL),
('Six of Crows', 'Leigh Bardugo', 'Fantasy', 2015, 465, 'Henry Holt and Co.', 'Enam orang buangan dengan keahlian berbahaya bersatu menjalankan misi pencurian mustahil demi imbalan besar.', NULL),

-- 2. SCIENCE FICTION (10 buku)
('Dune', 'Frank Herbert', 'Science Fiction', 1965, 412, 'Chilton Books', 'Perebutan kendali atas planet gurun Arrakis yang menjadi satu-satunya sumber zat rempah paling berharga di alam semesta.', NULL),
('Project Hail Mary', 'Andy Weir', 'Science Fiction', 2021, 476, 'Ballantine Books', 'Seorang ilmuwan terbangun di kapal luar angkasa tanpa ingatan awal dan harus menyelamatkan Bumi dari kepunahan.', NULL),
('The Martian', 'Andy Weir', 'Science Fiction', 2011, 369, 'Crown Publishing', 'Astronot yang tertinggal sendirian di Mars harus bertahan hidup menggunakan logika, sains, dan persediaan terbatas.', NULL),
('Neuromancer', 'William Gibson', 'Science Fiction', 1984, 271, 'Ace Books', 'Seorang peretas data direkrut untuk misi berisiko tinggi di jaringan siber masa depan yang gelap.', NULL),
('Foundation', 'Isaac Asimov', 'Science Fiction', 1951, 244, 'Gnome Press', 'Ilmuwan memprediksi jatuhnya Kekaisaran Galaksi dan membangun lembaga penjaga pengetahuan.', NULL),
('Ender''s Game', 'Orson Scott Card', 'Science Fiction', 1985, 324, 'Tor Books', 'Anak-anak berbakat dilatih di sekolah luar angkasa untuk menghadapi ancaman invasi alien.', NULL),
('The Left Hand of Darkness', 'Ursula K. Le Guin', 'Science Fiction', 1969, 286, 'Ace Books', 'Utusan kemanusiaan dikirim ke planet bersalju Winter untuk menjalin diplomasi lintas budaya.', NULL),
('Dark Matter', 'Blake Crouch', 'Science Fiction', 2016, 342, 'Crown', 'Seorang fisikawan diculik dan terbangun di kehidupan lain yang tidak pernah ia pilih.', NULL),
('The Three-Body Problem', 'Cixin Liu', 'Science Fiction', 2008, 400, 'Tor Books', 'Kontak rahasia dari era Revolusi Kebudayaan Tiongkok memicu ancaman invasi peradaban alien ke Bumi.', NULL),
('Ready Player One', 'Ernest Cline', 'Science Fiction', 2011, 374, 'Crown Publishing', 'Di dunia masa depan yang suram, remaja berburu telur paskah digital di dunia realitas virtual OASIS demi warisan raksasa.', NULL),

-- 3. DYSTOPIAN (10 buku)
('1984', 'George Orwell', 'Dystopian', 1949, 328, 'Secker & Warburg', 'Di bawah pengawasan totaliter Partai dan Big Brother, kebebasan berpikir dan fakta dimanipulasi setiap hari.', NULL),
('Fahrenheit 451', 'Ray Bradbury', 'Dystopian', 1953, 158, 'Ballantine Books', 'Di masyarakat yang melarang buku, petugas pemadam kebakaran bertugas membakar bacaan hingga muncul perlawanan.', NULL),
('The Hunger Games', 'Suzanne Collins', 'Dystopian', 2008, 374, 'Scholastic Press', 'Katniss Everdeen mengajukan diri menggantikan adiknya dalam ajang pertarungan mematikan siaran langsung Capitol.', NULL),
('Brave New World', 'Aldous Huxley', 'Dystopian', 1932, 268, 'Chatto & Windus', 'Masyarakat modern yang dikondisikan secara genetik dan hiburan instan kehilangan kedalaman emosi dan kebebasan.', NULL),
('The Handmaid''s Tale', 'Margaret Atwood', 'Dystopian', 1985, 311, 'McClelland and Stewart', 'Di rezim teokratis baru, perempuan kehilangan hak dasar dan dibagi berdasarkan peran sosial yang ketat.', NULL),
('Divergent', 'Veronica Roth', 'Dystopian', 2011, 487, 'Katherine Tegen Books', 'Masyarakat terbagi menjadi lima faksi berdasarkan sifat utama, dan pilihan faksi menentukan nasib seseorang.', NULL),
('The Maze Runner', 'James Dashner', 'Dystopian', 2009, 375, 'Delacorte Press', 'Sekelompok remaja terjebak di tengah labirin raksasa yang terus berubah sambil mencari jalan keluar.', NULL),
('Never Let Me Go', 'Kazuo Ishiguro', 'Dystopian', 2005, 288, 'Faber and Faber', 'Kenangan masa kecil di asrama terpencil perlahan mengungkap kebenaran pahit tentang masa depan para muridnya.', NULL),
('The Giver', 'Lois Lowry', 'Dystopian', 1993, 240, 'Houghton Mifflin', 'Di komunitas yang tampak sempurna tanpa rasa sakit maupun pilihan, seorang anak dipilih menyimpan seluruh ingatan masa lalu.', NULL),
('Station Eleven', 'Emily St. John Mandel', 'Dystopian', 2014, 333, 'Alfred A. Knopf', 'Setelah pandemi meruntuhkan peradaban modern, kelompok seniman keliling menjaga seni dan kemanusiaan tetap hidup.', NULL),

-- 4. ACTION & ADVENTURE (10 buku)
('Treasure Island', 'Robert Louis Stevenson', 'Action & Adventure', 1883, 292, 'Cassell & Co.', 'Peta harta karun bajak laut membawa Jim Hawkins ke pelayaran penuh pengkhianatan dan petualangan laut lepas.', NULL),
('The Count of Monte Cristo', 'Alexandre Dumas', 'Action & Adventure', 1844, 1276, 'Chapman and Hall', 'Pengkhianatan mengubah pelaut muda menjadi sosok misterius yang menyusun rencana pembalasan terukur.', NULL),
('Life of Pi', 'Yann Martel', 'Action & Adventure', 2001, 319, 'Knopf Canada', 'Setelah kapal karam di Samudra Pasifik, seorang remaja terombang-ambing di sekoci bersama seekor harimau Benggala.', NULL),
('Into the Wild', 'Jon Krakauer', 'Action & Adventure', 1996, 207, 'Villard Books', 'Perjalanan nyata Christopher McCandless meninggalkan harta dan kehidupan kota menuju pedalaman Alaska.', NULL),
('Jurassic Park', 'Michael Crichton', 'Action & Adventure', 1990, 399, 'Alfred A. Knopf', 'Taman hiburan dinosaurus hasil rekayasa genetika berubah menjadi krisis penyelamatan diri saat sistem keamanan gagal.', NULL),
('The Lost City of Z', 'David Grann', 'Action & Adventure', 2009, 339, 'Doubleday', 'Obsesi penjelajah mencari kota kuno hilang di hutan Amazon yang menelan banyak ekspedisi.', NULL),
('Shogun', 'James Clavell', 'Action & Adventure', 1975, 1152, 'Atheneum Books', 'Navigator Inggris terdampar di Jepang feodal dan terlibat dalam percaturan politik para penguasa perang.', NULL),
('King Solomon''s Mines', 'H. Rider Haggard', 'Action & Adventure', 1885, 259, 'Cassell & Co.', 'Ekspedisi melintasi padang pasir dan pegunungan terjal demi mencari jejak saudara yang hilang serta tambang kuno.', NULL),
('The Three Musketeers', 'Alexandre Dumas', 'Action & Adventure', 1844, 700, 'Baudry', 'Pemuda bernama d''Artagnan bergabung dengan tiga musketeer legendaris demi melindungi kehormatan kerajaan Prancis.', NULL),
('The Call of the Wild', 'Jack London', 'Action & Adventure', 1903, 232, 'Macmillan', 'Anjing peliharaan bernama Buck diculik dan harus bertahan hidup di alam liar Yukon pada masa demam emas.', NULL),

-- 5. ROMANCE (10 buku)
('Pride and Prejudice', 'Jane Austen', 'Romance', 1813, 279, 'T. Egerton', 'Kesalahpahaman, gengsi, dan perbedaan kelas sosial mewarnai dinamika Elizabeth Bennet dan Mr. Darcy.', NULL),
('Me Before You', 'Jojo Moyes', 'Romance', 2012, 369, 'Pamela Dorman Books', 'Pertemuan tak terduga antara Lou Clark dan Will Traynor perlahan mengubah cara pandang keduanya tentang hidup.', NULL),
('The Hating Game', 'Sally Thorne', 'Romance', 2016, 371, 'William Morrow', 'Persaingan kantor yang penuh adu mulut cerdas perlahan bergeser menjadi ketertarikan yang sulit disangkal.', NULL),
('Beach Read', 'Emily Henry', 'Romance', 2020, 361, 'Berkley Books', 'Dua penulis dengan gaya bertolak belakang saling menantang menulis genre lawan mereka selama musim panas.', NULL),
('Red, White & Royal Blue', 'Casey McQuiston', 'Romance', 2019, 421, 'St. Martin''s Griffin', 'Hubungan tak terduga antara putra Presiden Amerika Serikat dan pangeran Inggris memicu sorotan publik global.', NULL),
('Norwegian Wood', 'Haruki Murakami', 'Romance', 1987, 296, 'Kodansha', 'Kisah cinta, kehilangan, dan pencarian jati diri mahasiswa di Tokyo akhir era 1960-an.', NULL),
('Dear Eleanor', 'Pheobe Stone', 'Romance', 2010, 290, 'Arthur A. Levine Books', 'Dua sahabat remaja melakukan perjalanan lintas negara sambil mengejar harapan dan makna kedewasaan.', NULL),
('Dilan: Dia adalah Dilanku Tahun 1990', 'Pidi Baiq', 'Romance', 2014, 332, 'Pastel Books', 'Kisah pendekatan unik dan penuh canda Dilan kepada Milea di lingkungan sekolah Bandung tahun 1990.', NULL),
('The Notebook', 'Nicholas Sparks', 'Romance', 1996, 214, 'Warner Books', 'Kisah cinta abadi Noah dan Allie yang diuji oleh perbedaan status sosial, perpisahan perang, dan ingatan yang memudar.', NULL),
('Hujan', 'Tere Liye', 'Romance', 2016, 320, 'Gramedia Pustaka Utama', 'Pertemuan Lail dan Esok setelah bencana besar melahirkan kisah pendewasaan, kehilangan, dan keikhlasan di masa depan.', NULL),

-- 6. MYSTERY & THRILLER (10 buku)
('Gone Girl', 'Gillian Flynn', 'Mystery & Thriller', 2012, 422, 'Crown Publishing', 'Hilangnya Amy pada hari ulang tahun pernikahan kelima membuat sang suami menjadi sorotan utama dan penuh kejanggalan.', NULL),
('The Girl with the Dragon Tattoo', 'Stieg Larsson', 'Mystery & Thriller', 2005, 465, 'Norstedts Förlag', 'Jurnalis dan peretas tangguh bekerja sama mengungkap misteri hilangnya anggota keluarga kaya puluhan tahun lalu.', NULL),
('And Then There Were None', 'Agatha Christie', 'Mystery & Thriller', 1939, 272, 'Collins Crime Club', 'Sepuluh orang asing diundang ke pulau terpencil dan satu per satu menghadapi tuduhan masa lalu yang mematikan.', NULL),
('The Silent Patient', 'Alex Michaelides', 'Mystery & Thriller', 2019, 325, 'Celadon Books', 'Pelukis terkenal membisu setelah peristiwa penembakan, dan seorang psikoterapis bertekad mengungkap alasannya.', NULL),
('Sharp Objects', 'Gillian Flynn', 'Mystery & Thriller', 2006, 254, 'Shaye Areheart Books', 'Reporter kembali ke kota asalnya untuk meliput kasus hilangnya gadis-gadis dan menghadapi luka keluarganya sendiri.', NULL),
('Big Little Lies', 'Liane Moriarty', 'Mystery & Thriller', 2014, 460, 'Amy Einhorn Books', 'Kehidupan tampak sempurna para orang tua di sekolah pesisir menyimpan rahasia dan ketegangan yang memuncak.', NULL),
('Gadis Kretek', 'Ratih Kumala', 'Mystery & Thriller', 2012, 276, 'Gramedia Pustaka Utama', 'Pencarian jejak masa lalu keluarga industri kretek mengungkap rahasia cinta, ambisi, dan sejarah yang tersembunyi.', NULL),
('Aroma Karsa', 'Dee Lestari', 'Mystery & Thriller', 2018, 712, 'Bentang Pustaka', 'Ketajaman indra penciuman membawa penelusuran menuju misteri pusaka botani dan rahasia keluarga.', NULL),
('Murder on the Orient Express', 'Agatha Christie', 'Mystery & Thriller', 1934, 256, 'Collins Crime Club', 'Detektif Hercule Poirot menyelidiki pembunuhan misterius di dalam kereta mewah yang terjebak badai salju.', NULL),
('The Da Vinci Code', 'Dan Brown', 'Mystery & Thriller', 2003, 489, 'Doubleday', 'Pembunuhan kurator Museum Louvre menyeret seorang profesor simbologi dalam perburuan sandi dan rahasia sejarah kuno.', NULL),

-- 7. HORROR (10 buku)
('The Shining', 'Stephen King', 'Horror', 1977, 447, 'Doubleday', 'Terisolasi di hotel pegunungan saat musim dingin, keluarga kecil menghadapi teror psikologis dan kekuatan gaib.', NULL),
('Dracula', 'Bram Stoker', 'Horror', 1897, 418, 'Archibald Constable and Co.', 'Ancaman makhluk penghisap darah dari Transilvania menyebar ke Inggris dan memicu perburuan menegangkan.', NULL),
('Bird Box', 'Josh Malerman', 'Horror', 2014, 262, 'Ecco Press', 'Entitas misterius membuat siapa pun yang melihatnya kehilangan akal, memaksa manusia bertahan dengan mata tertutup.', NULL),
('Mexican Gothic', 'Silvia Moreno-Garcia', 'Horror', 2020, 301, 'Del Rey', 'Perempuan muda mengunjungi rumah megah terpencil di Meksiko dan menemukan rahasia kelam keluarga tuan rumah.', NULL),
('The Haunting of Hill House', 'Shirley Jackson', 'Horror', 1959, 246, 'Viking Press', 'Peneliti dan beberapa tamu menginap di rumah tua berhantu yang perlahan menguji kewarasan mereka.', NULL),
('It', 'Stephen King', 'Horror', 1986, 1138, 'Viking Press', 'Sekelompok anak di kota kecil menghadapi teror entitas kuno yang kembali muncul setiap siklus puluhan tahun.', NULL),
('Janur Ireng', 'SimpleMan', 'Horror', 2023, 272, 'KawahMedia', 'Konflik keluarga dan ilmu hitam berujung pada kutukan yang mengancam nyawa keturunannya.', NULL),
('Sewu Dino', 'SimpleMan', 'Horror', 2022, 232, 'KawahMedia', 'Perjanjian mistis ribuan hari menyeret perawat muda ke ritual gaib penuh bahaya di pelosok.', NULL),
('Frankenstein', 'Mary Shelley', 'Horror', 1818, 280, 'Lackington, Hughes, Harding, Mavor & Jones', 'Ambisi ilmuwan muda menciptakan kehidupan baru berujung tragedi ketika makhluk ciptaannya ditolak oleh dunia.', NULL),
('Pet Sematary', 'Stephen King', 'Horror', 1983, 374, 'Doubleday', 'Pemakaman misterius di balik hutan menyimpan kekuatan gelap yang mampu membangkitkan kematian dengan harga mengerikan.', NULL),

-- 8. HISTORICAL FICTION (10 buku)
('The Nightingale', 'Kristin Hannah', 'Historical Fiction', 2015, 440, 'St. Martin''s Press', 'Dua saudara perempuan di Prancis menempuh jalan berbeda dalam bertahan hidup dan melawan pendudukan saat Perang Dunia II.', NULL),
('All the Light We Cannot See', 'Anthony Doerr', 'Historical Fiction', 2014, 531, 'Scribner', 'Kisah gadis tunanetra di Prancis dan pemuda Jerman yang jalannya bersinggungan di tengah kecamuk perang.', NULL),
('Pachinko', 'Min Jin Lee', 'Historical Fiction', 2017, 490, 'Grand Central Publishing', 'Perjalanan lintas generasi keluarga imigran Korea di Jepang yang menghadapi diskriminasi, kerja keras, dan harapan.', NULL),
('The Book Thief', 'Markus Zusak', 'Historical Fiction', 2005, 552, 'Picador', 'Di Jerman masa perang, seorang gadis kecil menemukan pelipur lara dan kekuatan kata-kata melalui buku-buku yang ia curi.', NULL),
('Memoirs of a Geisha', 'Arthur Golden', 'Historical Fiction', 1997, 434, 'Alfred A. Knopf', 'Perjalanan anak desa miskin menapaki kerasnya dunia seni dan tradisi geisha di Kyoto.', NULL),
('Laut Bercerita', 'Leila S. Chudori', 'Historical Fiction', 2017, 379, 'Kepustakaan Populer Gramedia', 'Mengangkat luka kehilangan, persahabatan aktivis, dan ingatan keluarga di balik pergolakan politik akhir Orde Baru.', NULL),
('Gadis Pantai', 'Pramoedya Ananta Toer', 'Historical Fiction', 1987, 250, 'Hasta Mitra', 'Potret keteguhan gadis nelayan yang dipaksa masuk ke lingkungan priayi feodal Jawa pada masa kolonial.', NULL),
('Amba', 'Laksmi Pamuntjak', 'Historical Fiction', 2012, 504, 'Gramedia Pustaka Utama', 'Kisah cinta dan pencarian jejak masa lalu yang bertaut dengan tragedi sejarah Pulau Buru.', NULL),
('Bumi Manusia', 'Pramoedya Ananta Toer', 'Historical Fiction', 1980, 535, 'Hasta Mitra', 'Perjuangan Minke, pemuda pribumi berpendidikan Belanda, melawan ketidakadilan kolonial dan memperjuangkan martabat manusia.', NULL),
('The Pillars of the Earth', 'Ken Follett', 'Historical Fiction', 1989, 973, 'Macmillan', 'Pembangunan katedral megah di Inggris abad ke-12 menjadi pusat intrik politik, perang saudara, dan ambisi manusia.', NULL);