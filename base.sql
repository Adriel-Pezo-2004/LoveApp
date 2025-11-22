-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 25-10-2025 a las 06:18:21
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `lovemark`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ActualizarCliente` (IN `p_ruc_cliente` VARCHAR(20), IN `p_nueva_razon_social` VARCHAR(100))   BEGIN
    UPDATE clientes
    SET razon_social = p_nueva_razon_social
    WHERE ruc_cliente = p_ruc_cliente;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ActualizarDetalleCantidad` (IN `p_id_factura` VARCHAR(10), IN `p_nueva_cantidad` INT)   BEGIN
    DECLARE v_precio DECIMAL(10,2);
    DECLARE v_codigo_servicio VARCHAR(6);

    -- Obtener el codigo_servicio del detalle
    SELECT codigo_servicio INTO v_codigo_servicio 
    FROM detalle_factura WHERE id_factura = p_id_factura;
    
    -- Obtener el precio del servicio
    SELECT precio INTO v_precio 
    FROM servicios WHERE codigo_servicio = v_codigo_servicio;

    -- Actualizar la cantidad Y recalcular el costo_total
    UPDATE detalle_factura
    SET 
        cantidad = p_nueva_cantidad,
        costo_total = (v_precio * p_nueva_cantidad)
    WHERE id_factura = p_id_factura;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ActualizarServicioPrecio` (IN `p_codigo_servicio` VARCHAR(6), IN `p_nuevo_precio` DECIMAL(10,2))   BEGIN
    UPDATE servicios
    SET precio = p_nuevo_precio
    WHERE codigo_servicio = p_codigo_servicio;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_AgregarDetalleFactura` (IN `p_id_factura` VARCHAR(10), IN `p_codigo_factura` INT, IN `p_codigo_servicio` VARCHAR(6), IN `p_cantidad` INT)   BEGIN
    -- Se asume que el TRIGGER 'tr_CalcularCostoTotalDetalle' 
    -- calculará el costo_total automáticamente.
    INSERT INTO detalle_factura (id_factura, codigo_servicio, codigo_factura, cantidad)
    VALUES (p_id_factura, p_codigo_servicio, p_codigo_factura, p_cantidad);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_CrearCliente` (IN `p_ruc_cliente` VARCHAR(20), IN `p_razon_social` VARCHAR(100))   BEGIN
    INSERT INTO clientes (ruc_cliente, razon_social)
    VALUES (p_ruc_cliente, p_razon_social);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_CrearFactura` (IN `p_fecha` DATE, IN `p_ruc_cliente` VARCHAR(20), IN `p_ruc_empresa` VARCHAR(20), OUT `p_codigo_factura_nuevo` INT)   BEGIN
    INSERT INTO factura (fecha, ruc_cliente, ruc_empresa)
    VALUES (p_fecha, p_ruc_cliente, p_ruc_empresa);
    
    SET p_codigo_factura_nuevo = LAST_INSERT_ID();
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_CrearServicio` (IN `p_codigo_servicio` VARCHAR(6), IN `p_nombre_servicio` VARCHAR(100), IN `p_descripcion_servicio` VARCHAR(100), IN `p_precio` DECIMAL(10,2), IN `p_categoria` VARCHAR(20))   BEGIN
    INSERT INTO servicios (codigo_servicio, nombre_servicio, descripcion_servicio, precio, categoria)
    VALUES (p_codigo_servicio, p_nombre_servicio, p_descripcion_servicio, p_precio, p_categoria);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_EliminarClienteCascada` (IN `p_ruc_cliente` VARCHAR(20))   BEGIN
    -- Iniciar transacción
    START TRANSACTION;
    
    -- 1. Borrar todos los detalles de todas las facturas de ese cliente
    DELETE FROM detalle_factura 
    WHERE codigo_factura IN (
        SELECT codigo_factura FROM factura WHERE ruc_cliente = p_ruc_cliente
    );
    
    -- 2. Borrar todas las facturas de ese cliente
    DELETE FROM factura 
    WHERE ruc_cliente = p_ruc_cliente;
    
    -- 3. Borrar al cliente
    DELETE FROM clientes 
    WHERE ruc_cliente = p_ruc_cliente;
    
    -- Confirmar transacción
    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_EliminarDetalleFactura` (IN `p_id_factura` VARCHAR(10))   BEGIN
    DELETE FROM detalle_factura WHERE id_factura = p_id_factura;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_EliminarFacturaCascada` (IN `p_codigo_factura` INT)   BEGIN
    -- Iniciar transacción
    START TRANSACTION;
    
    -- 1. Borrar los detalles asociados
    DELETE FROM detalle_factura 
    WHERE codigo_factura = p_codigo_factura;
    
    -- 2. Borrar la factura (cabecera)
    DELETE FROM factura 
    WHERE codigo_factura = p_codigo_factura;
    
    -- Confirmar transacción
    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_EliminarServicioCascada` (IN `p_codigo_servicio` VARCHAR(6))   BEGIN
    -- Iniciar transacción
    START TRANSACTION;
    
    -- 1. Borrar los detalles asociados a ese servicio
    DELETE FROM detalle_factura 
    WHERE codigo_servicio = p_codigo_servicio;
    
    -- 2. Borrar el servicio
    DELETE FROM servicios 
    WHERE codigo_servicio = p_codigo_servicio;
    
    -- Confirmar transacción
    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_LeerClientePorRUC` (IN `p_ruc_cliente` VARCHAR(20))   BEGIN
    SELECT * FROM clientes WHERE ruc_cliente = p_ruc_cliente;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_LeerDetallesPorFactura` (IN `p_codigo_factura` INT)   BEGIN
    SELECT d.id_factura, s.nombre_servicio, d.cantidad, s.precio AS precio_unitario, d.costo_total
    FROM detalle_factura d
    JOIN servicios s ON d.codigo_servicio = s.codigo_servicio
    WHERE d.codigo_factura = p_codigo_factura;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_LeerFacturaPorCodigo` (IN `p_codigo_factura` INT)   BEGIN
    SELECT f.codigo_factura, f.fecha, c.razon_social, e.nombre_empresa
    FROM factura f
    JOIN clientes c ON f.ruc_cliente = c.ruc_cliente
    JOIN empresa e ON f.ruc_empresa = e.ruc_empresa
    WHERE f.codigo_factura = p_codigo_factura;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_LeerServicioPorCodigo` (IN `p_codigo_servicio` VARCHAR(6))   BEGIN
    SELECT * FROM servicios WHERE codigo_servicio = p_codigo_servicio;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ListarClientes` ()   BEGIN
    SELECT * FROM clientes ORDER BY razon_social;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ListarFacturasPorCliente` (IN `p_ruc_cliente` VARCHAR(20))   BEGIN
    SELECT * FROM factura 
    WHERE ruc_cliente = p_ruc_cliente 
    ORDER BY fecha DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ListarFacturasPorRangoFechas` (IN `p_fecha_inicio` DATE, IN `p_fecha_fin` DATE)   BEGIN
    SELECT * FROM factura
    WHERE fecha BETWEEN p_fecha_inicio AND p_fecha_fin
    ORDER BY fecha;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ListarServicios` ()   BEGIN
    SELECT * FROM servicios ORDER BY nombre_servicio;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ListarServiciosPorCategoria` (IN `p_categoria` VARCHAR(20))   BEGIN
    SELECT * FROM servicios WHERE categoria = p_categoria ORDER BY nombre_servicio;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `ruc_cliente` varchar(20) NOT NULL,
  `razon_social` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_factura`
--

CREATE TABLE `detalle_factura` (
  `id_factura` varchar(10) NOT NULL,
  `codigo_servicio` varchar(6) NOT NULL,
  `codigo_factura` int(15) NOT NULL,
  `cantidad` int(5) NOT NULL,
  `costo_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Disparadores `detalle_factura`
--
DELIMITER $$
CREATE TRIGGER `tr_CalcularCostoTotalDetalle_INSERT` BEFORE INSERT ON `detalle_factura` FOR EACH ROW BEGIN
    DECLARE v_precio DECIMAL(10,2);
    
    -- Obtener el precio del servicio correspondiente
    SELECT precio 
    INTO v_precio 
    FROM servicios 
    WHERE codigo_servicio = NEW.codigo_servicio;
    
    -- Calcular y asignar el costo total a la nueva fila
    SET NEW.costo_total = NEW.cantidad * v_precio;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_CalcularCostoTotalDetalle_UPDATE` BEFORE UPDATE ON `detalle_factura` FOR EACH ROW BEGIN
    DECLARE v_precio DECIMAL(10,2);
    
    -- Obtener el precio del servicio (podría ser el mismo o uno nuevo)
    SELECT precio 
    INTO v_precio 
    FROM servicios 
    WHERE codigo_servicio = NEW.codigo_servicio;
    
    -- Recalcular y asignar el costo total a la fila actualizada
    SET NEW.costo_total = NEW.cantidad * v_precio;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empresa`
--

CREATE TABLE `empresa` (
  `ruc_empresa` varchar(20) NOT NULL,
  `nombre_empresa` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `factura`
--

CREATE TABLE `factura` (
  `codigo_factura` int(15) NOT NULL,
  `fecha` date NOT NULL,
  `ruc_cliente` varchar(20) NOT NULL,
  `ruc_empresa` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Disparadores `factura`
--
DELIMITER $$
CREATE TRIGGER `tr_EvitarAutoFactura` BEFORE INSERT ON `factura` FOR EACH ROW BEGIN
    -- Comprobar si el RUC del cliente es el mismo que el de la empresa
    IF NEW.ruc_cliente = NEW.ruc_empresa THEN
        -- Si son iguales, se lanza un error y se cancela el INSERT
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: El RUC del cliente no puede ser igual al RUC de la empresa.';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicios`
--

CREATE TABLE `servicios` (
  `codigo_servicio` varchar(6) NOT NULL,
  `nombre_servicio` varchar(100) NOT NULL,
  `descripcion_servicio` varchar(100) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `categoria` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`ruc_cliente`);

--
-- Indices de la tabla `detalle_factura`
--
ALTER TABLE `detalle_factura`
  ADD PRIMARY KEY (`id_factura`),
  ADD KEY `codigo_servicio` (`codigo_servicio`),
  ADD KEY `codigo_factura` (`codigo_factura`);

--
-- Indices de la tabla `empresa`
--
ALTER TABLE `empresa`
  ADD PRIMARY KEY (`ruc_empresa`);

--
-- Indices de la tabla `factura`
--
ALTER TABLE `factura`
  ADD PRIMARY KEY (`codigo_factura`),
  ADD KEY `FECHA` (`fecha`),
  ADD KEY `ruc_cliente` (`ruc_cliente`),
  ADD KEY `ruc_empresa` (`ruc_empresa`);

--
-- Indices de la tabla `servicios`
--
ALTER TABLE `servicios`
  ADD PRIMARY KEY (`codigo_servicio`),
  ADD KEY `CATEGORIA` (`categoria`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `factura`
--
ALTER TABLE `factura`
  MODIFY `codigo_factura` int(15) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `detalle_factura`
--
ALTER TABLE `detalle_factura`
  ADD CONSTRAINT `codigo_factura` FOREIGN KEY (`codigo_factura`) REFERENCES `factura` (`codigo_factura`),
  ADD CONSTRAINT `codigo_servicio` FOREIGN KEY (`codigo_servicio`) REFERENCES `servicios` (`codigo_servicio`);

--
-- Filtros para la tabla `factura`
--
ALTER TABLE `factura`
  ADD CONSTRAINT `ruc_cliente` FOREIGN KEY (`ruc_cliente`) REFERENCES `clientes` (`ruc_cliente`),
  ADD CONSTRAINT `ruc_empresa` FOREIGN KEY (`ruc_empresa`) REFERENCES `empresa` (`ruc_empresa`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
