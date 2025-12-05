-- MySQL dump 10.13  Distrib 8.0.43, for Win64 (x86_64)
--
-- Host: localhost    Database: proyecto
-- ------------------------------------------------------
-- Server version	8.0.43

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `citas`
--

DROP TABLE IF EXISTS `citas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `citas` (
  `idCita` int NOT NULL AUTO_INCREMENT,
  `idUser` int NOT NULL,
  `fecha_cita` date NOT NULL,
  `hora_cita` time DEFAULT NULL,
  `motivo_cita` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`idCita`),
  KEY `idUser` (`idUser`),
  CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`idUser`) REFERENCES `users_data` (`idUser`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `citas`
--

LOCK TABLES `citas` WRITE;
/*!40000 ALTER TABLE `citas` DISABLE KEYS */;
INSERT INTO `citas` VALUES (11,12,'2026-12-25','01:15:00','Primera Consulta'),(12,10,'2026-01-10','15:00:00','limpieza'),(13,11,'2026-02-15','17:00:00','cambio de ligas'),(14,5,'2026-09-30','10:10:00','jo'),(15,12,'2025-12-27','12:12:00','eeeeeeeeeeeee'),(16,5,'2027-05-02','02:02:00','jii');
/*!40000 ALTER TABLE `citas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `noticias`
--

DROP TABLE IF EXISTS `noticias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `noticias` (
  `idNoticia` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `imagen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `texto` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` date NOT NULL,
  `idUser` int DEFAULT NULL,
  PRIMARY KEY (`idNoticia`),
  UNIQUE KEY `titulo` (`titulo`),
  KEY `idUser` (`idUser`),
  CONSTRAINT `noticias_ibfk_1` FOREIGN KEY (`idUser`) REFERENCES `users_data` (`idUser`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `noticias`
--

LOCK TABLES `noticias` WRITE;
/*!40000 ALTER TABLE `noticias` DISABLE KEYS */;
INSERT INTO `noticias` VALUES (8,'CAMBIOS DE LIGAS','C:/xampp/htdocs/proyecto/src/../public/uploads/22b04e879b182a895580.jpeg','ligas de recambio a paciente, control mensual','2025-11-24',5),(9,'ANESTESIAS','C:/xampp/htdocs/proyecto/src/../public/uploads/e16b57694880839e3385.jpeg','anestesias locales','2025-11-24',5),(10,'NUEVOS BREAKERS','C:/xampp/htdocs/proyecto/src/../public/uploads/b88a2b84ca3ae1504ce3.jpeg','modalidad nueva de breakers','2025-11-24',5),(11,'PANORAMICA','C:/xampp/htdocs/proyecto/src/../public/uploads/e50f31054e33ee1c4d26.jpeg','todo tipo de panoramica funcionales y nuevas','2025-11-24',5),(12,'RETENEDORES','C:/xampp/htdocs/proyecto/src/../public/uploads/832bf2498db86be2ad52.jpeg','despues que quitan lo breakers despues tocan retenedores para segir el tratamiento','2025-11-24',5),(13,'CONSULTORIO','C:/xampp/htdocs/proyecto/src/../public/uploads/c992665d95b7d8f7d580.jpg','nuetras consultorios y equipaciones','2025-11-24',5);
/*!40000 ALTER TABLE `noticias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users_data`
--

DROP TABLE IF EXISTS `users_data`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users_data` (
  `idUser` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellidos` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `direccion` text COLLATE utf8mb4_unicode_ci,
  `sexo` enum('M','F','O') COLLATE utf8mb4_unicode_ci DEFAULT 'O',
  PRIMARY KEY (`idUser`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users_data`
--

LOCK TABLES `users_data` WRITE;
/*!40000 ALTER TABLE `users_data` DISABLE KEYS */;
INSERT INTO `users_data` VALUES (5,'administrador','administrador','admin@gmail.com','603107658','1990-09-11','28025 7','M'),(10,'johana','requena','joha@gmail.com','6055432','1970-12-02','calle el escorial 34 madrid','F'),(11,'Jose Gregorio','Griman De lima','josegre333@gmail.com','7657677','1980-04-11','calle caracas 25','M'),(12,'betzabeth','rios','rios@gmail.com','6765403','1990-04-15','calle londres 31','F'),(13,'maria','silva','maria@gmail.com','5673241','1986-05-05','calle rio 17','F'),(14,'kkKK','kk','kk@kk.kk','kk','1985-09-11','kk','M');
/*!40000 ALTER TABLE `users_data` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users_login`
--

DROP TABLE IF EXISTS `users_login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users_login` (
  `idLogin` int NOT NULL AUTO_INCREMENT,
  `idUser` int NOT NULL,
  `usuario` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol` enum('admin','user') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  PRIMARY KEY (`idLogin`),
  UNIQUE KEY `idUser` (`idUser`),
  UNIQUE KEY `usuario` (`usuario`),
  CONSTRAINT `users_login_ibfk_1` FOREIGN KEY (`idUser`) REFERENCES `users_data` (`idUser`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users_login`
--

LOCK TABLES `users_login` WRITE;
/*!40000 ALTER TABLE `users_login` DISABLE KEYS */;
INSERT INTO `users_login` VALUES (5,5,'admin','$2y$10$E0FnGGFtpfy.lF2OHzdrFOUj7c0PXeM0lmM9XNWX8Q/GRgLqTWWmi','admin'),(10,10,'johana','$2y$10$ZpjZ2djqcs4iowmcQzJwJe0LBLOj6geG3bfjSpKFoYDTsptLccvXe','user'),(11,11,'josegre','$2y$10$A6mt5KKOurNmkW6T6ae5au4kw6iUuRSK5jbOMGLkCNV67JQ1sjIiK','user'),(12,12,'betza','$2y$10$SZGgJ/1TZJ3b.fok9YPCS.zBj3xNjHZT.B9BYKXPYQiJV7G4WQSH6','user'),(13,13,'maria@gmail.com','$2y$10$m8YSoISt7KfDxfMGhLKB8uNbGYnYtYk7Y4jMBjqRPk6dzSJzWq/wS','user'),(14,14,'kk@kk.kk','$2y$10$UE1VC5zr0OHTvo7vjWeBfuMQkqiamyAWrzq0Gb1suPaZZj7zz1.sC','user');
/*!40000 ALTER TABLE `users_login` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-12-04 21:09:23
