package All_Top_Java_Programs;

import java.util.Scanner;

public class StringPalnidrome {

	public static boolean isPalindrome(String str) {
		String sb = new StringBuilder(str).reverse().toString();
		return str.equalsIgnoreCase(sb);

	}

	public static void main(String arg[]) {
		Scanner sc = new Scanner(System.in);
		System.out.println("Eneter a String :  ");
		String str = sc.next();
		if (isPalindrome(str)) {
			System.out.println(str + " is palindrome String");
		} else {
			System.out.println(str + " is not palindrome String");
		}
		sc.close();
	}

}
