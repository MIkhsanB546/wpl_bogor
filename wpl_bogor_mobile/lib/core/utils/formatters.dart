import 'package:intl/intl.dart';

final NumberFormat _rupiah = NumberFormat.currency(
  locale: 'id_ID',
  symbol: 'Rp ',
  decimalDigits: 0,
);

String formatRupiah(num value) => _rupiah.format(value);

String formatTanggal(DateTime? tanggal) {
  if (tanggal == null) {
    return '-';
  }

  return DateFormat('d MMMM yyyy', 'id_ID').format(tanggal);
}

String formatTanggalSingkat(DateTime? tanggal) {
  if (tanggal == null) {
    return '-';
  }

  return DateFormat('d MMM yyyy', 'id_ID').format(tanggal);
}

String formatTanggalWaktu(DateTime? tanggal) {
  if (tanggal == null) {
    return '-';
  }

  return DateFormat('d MMM yyyy HH:mm', 'id_ID').format(tanggal);
}

DateTime? parseTanggal(String? value) {
  if (value == null || value.isEmpty) {
    return null;
  }

  return DateTime.tryParse(value);
}

String nomorWhatsapp(String nilai) {
  final angka = nilai.replaceAll(RegExp(r'[^0-9]'), '');

  if (angka.startsWith('0')) {
    return '62${angka.substring(1)}';
  }

  return angka;
}
