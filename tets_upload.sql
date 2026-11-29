create database tets_upload;
use tets_upload;

Create table personne(
    id int primary key auto_increment,
    nom varchar(50),
    prenom varchar(50),
    email varchar(100)
);

create table Etudiant(
    id int primary key auto_increment,
    matricule varchar(20),
    nom varchar(50),
    prenom varchar(50),
    email varchar(100),
    filiere varchar(50),
    niveau varchar(20)
);