from cryptography.fernet import Fernet
import os

def generate_key():
    """Generate a key and save it as mykey.key if it doesn't exist."""
    if not os.path.exists("mykey.key"):
        key = Fernet.generate_key()
        with open("mykey.key", "wb") as f:
            f.write(key)
        print("Encryption key generated and saved as 'mykey.key'.")
    else:
        print("Using existing key: 'mykey.key'.")

def load_key():
    """Load the encryption key."""
    with open("mykey.key", "rb") as f:
        return f.read()

def encrypt_file(filename):
    """Encrypt the file and overwrite it."""
    key = load_key()
    cipher = Fernet(key)

    with open(filename, "rb") as f:
        data = f.read()

    encrypted_data = cipher.encrypt(data)

    # Overwrite original file
    with open(filename, "wb") as f:
        f.write(encrypted_data)

    print(f"File '{filename}' encrypted successfully (original file overwritten).")

def decrypt_file(filename):
    """Decrypt the file and overwrite it."""
    key = load_key()
    cipher = Fernet(key)

    with open(filename, "rb") as f:
        encrypted_data = f.read()

    decrypted_data = cipher.decrypt(encrypted_data)

    # Overwrite original file
    with open(filename, "wb") as f:
        f.write(decrypted_data)

    print(f"File '{filename}' decrypted successfully (original file overwritten).")

# -------------------- MAIN --------------------
def main():
    generate_key()
    
    action = input("Do you want to ENCRYPT or DECRYPT a file? (E/D): ").strip().upper()
    filename = input("Enter the filename (with extension): ").strip()

    if not os.path.exists(filename):
        print("Error: File not found!")
        return

    if action == "E":
        encrypt_file(filename)
    elif action == "D":
        decrypt_file(filename)
    else:
        print("Invalid option! Choose E for encrypt or D for decrypt.")

if __name__ == "__main__":
    main()
