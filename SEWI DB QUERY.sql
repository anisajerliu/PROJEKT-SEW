--TABELA E PERDORUESVE

CREATE TABLE perdoruesit (
    id INT IDENTITY(1,1) PRIMARY KEY,
    emri VARCHAR(50) NOT NULL,
    mbiemri VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    fjalekalimi VARCHAR(255) NOT NULL,
    roli VARCHAR(30) NOT NULL,
    telefoni INT,
);


--TABELA E PROFILEVE TE OFRUESVE

CREATE TABLE profilet_ofruesve (
    id INT IDENTITY(1,1) PRIMARY KEY,
    perdoruesi_id INT NOT NULL UNIQUE,
    emri_biznesit VARCHAR(100),
    pershkrimi TEXT,
    telefoni VARCHAR(30),
    adresa VARCHAR(150),
    qyteti VARCHAR(100),
    pervoja INT,

    FOREIGN KEY (perdoruesi_id)
    REFERENCES perdoruesit(id)
   
);


-- TABELA E KATEGORIVE

CREATE TABLE kategorite (
    id INT IDENTITY(1,1) PRIMARY KEY,
    emri VARCHAR(100) NOT NULL,
    pershkrimi TEXT
);


-- TABELA E SHERBIMEVE

CREATE TABLE sherbimet (
    id INT IDENTITY(1,1) PRIMARY KEY,
    ofruesi_id INT NOT NULL,
    kategoria_id INT NOT NULL,
    emri VARCHAR(100) NOT NULL,
    pershkrimi TEXT,
    cmimi DECIMAL(10,2),
    qyteti VARCHAR(100) NOT NULL,
    adresa VARCHAR(150),
    statusi VARCHAR(20)

    FOREIGN KEY (ofruesi_id)
    REFERENCES perdoruesit(id),

    FOREIGN KEY (kategoria_id)
    REFERENCES kategorite(id)
    
);


-- TABELA E VLERESIMEVE DHE KOMENTEVE

CREATE TABLE vleresimet (
    id INT IDENTITY(1,1) PRIMARY KEY,
    klienti_id INT NOT NULL UNIQUE,
    sherbimi_id INT NOT NULL UNIQUE,
    vleresimi INT NOT NULL CHECK (vleresimi BETWEEN 1 AND 5),
    komenti TEXT,

    FOREIGN KEY (klienti_id)
    REFERENCES perdoruesit(id),


    FOREIGN KEY (sherbimi_id)
    REFERENCES sherbimet(id),
    
);



--TABELA E SHERBIMEVE TE PREFERUARA

CREATE TABLE preferuarat (
    id INT IDENTITY(1,1) PRIMARY KEY,
    klienti_id INT NOT NULL UNIQUE,
    sherbimi_id INT NOT NULL UNIQUE,
    FOREIGN KEY (klienti_id)
    REFERENCES perdoruesit(id),

    FOREIGN KEY (sherbimi_id)
    REFERENCES sherbimet(id),

);


