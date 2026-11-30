-- Demo catalog: populate only an empty catalog; never overwrite existing items.
INSERT INTO sanpham (TenSanPham,Loai,MoTa,Gia,DangBan)
SELECT demo.TenSanPham,demo.Loai,demo.MoTa,demo.Gia,1
FROM (
    SELECT 'Bỏng ngọt vừa' AS TenSanPham,'Bong' AS Loai,'Một phần bỏng ngọt cỡ vừa.' AS MoTa,35000 AS Gia
    UNION ALL SELECT 'Bỏng caramel lớn','Bong','Một phần bỏng caramel cỡ lớn.',55000
    UNION ALL SELECT 'Nước ngọt vừa','Nuoc','Một ly nước ngọt cỡ vừa.',25000
    UNION ALL SELECT 'Nước suối','Nuoc','Một chai nước suối 500 ml.',15000
    UNION ALL SELECT 'Combo một người','Combo','Một bỏng ngọt vừa và một nước ngọt vừa.',55000
    UNION ALL SELECT 'Combo hai người','Combo','Một bỏng caramel lớn và hai nước ngọt vừa.',95000
) AS demo
WHERE NOT EXISTS (SELECT 1 FROM sanpham);
