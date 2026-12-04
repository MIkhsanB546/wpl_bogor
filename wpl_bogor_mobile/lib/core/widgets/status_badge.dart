import 'package:flutter/material.dart';

class StatusBadge extends StatelessWidget {
  const StatusBadge({
    required this.label,
    required this.color,
    super.key,
  });

  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontSize: 12,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}

Color warnaStatusPemesanan(String? status) {
  switch (status) {
    case 'menunggu_persetujuan':
      return const Color(0xFFB45309);
    case 'menunggu_konfirmasi_alternatif':
      return const Color(0xFF7C3AED);
    case 'disetujui':
      return const Color(0xFF047857);
    case 'ditolak':
      return const Color(0xFFBE123C);
    case 'dibatalkan':
      return const Color(0xFF64748B);
    case 'selesai':
      return const Color(0xFF0369A1);
    default:
      return const Color(0xFF475569);
  }
}

Color warnaStatusPembayaran(String? status) {
  switch (status) {
    case 'lunas':
      return const Color(0xFF047857);
    case 'belum_dibayar':
      return const Color(0xFFB45309);
    default:
      return const Color(0xFF475569);
  }
}

Color warnaStatusAlternatif(String? status) {
  switch (status) {
    case 'diterima':
      return const Color(0xFF047857);
    case 'ditolak':
      return const Color(0xFFBE123C);
    case 'ditawarkan':
      return const Color(0xFFB45309);
    default:
      return const Color(0xFF475569);
  }
}
