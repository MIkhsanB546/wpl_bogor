class User {
  const User({
    required this.id,
    required this.nama,
    required this.email,
    required this.role,
    required this.roleLabel,
    required this.aktif,
    this.nomorTelepon,
  });

  final int id;
  final String nama;
  final String email;
  final String? nomorTelepon;
  final String role;
  final String roleLabel;
  final bool aktif;

  factory User.fromJson(Map<String, dynamic> json) {
    return User(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nama: json['nama']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      nomorTelepon: json['nomor_telepon']?.toString(),
      role: json['role']?.toString() ?? 'pengunjung',
      roleLabel: json['role_label']?.toString() ?? 'Pengunjung',
      aktif: json['aktif'] == true,
    );
  }

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'id': id,
      'nama': nama,
      'email': email,
      'nomor_telepon': nomorTelepon,
      'role': role,
      'role_label': roleLabel,
      'aktif': aktif,
    };
  }
}
